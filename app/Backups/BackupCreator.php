<?php

namespace App\Backups;

use App\Models\BackupRun;
use App\Net\SafeHttp;
use FilesystemIterator;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Makes one backup: a database snapshot, the stored images and the key file, archived, encrypted and
 * uploaded to the backups disk, then applies retention. Every run is recorded in backup_runs.
 */
class BackupCreator
{
    // Shared with restores, so the two never run at the same time
    public const string LOCK = 'backup';
    protected const int LOCK_SECONDS = 7200;
    protected const int UPLOAD_ATTEMPTS = 2;

    /**
     * @throws BackupException when another backup or restore is running, or the run failed (it is recorded)
     */
    public function run(): BackupRun
    {
        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);
        if (!$lock->get()) {
            throw new BackupException('A backup is already running.');
        }

        $run = BackupRun::start(BackupRun::BACKUP);
        $workDir = storage_path('backup-tmp/' . bin2hex(random_bytes(8)));
        try {
            Backups::ensureConfigured();
            $this->prepare($workDir);

            $name = BackupRetention::nameFor(now());
            $size = $this->upload($workDir, $name);
            $this->applyRetention();

            $run->succeed($name, $size);

            return $run;
        } catch (Throwable $exception) {
            $message = self::describe($exception);
            $run->fail($message);
            Log::warning('Backup failed', ['error' => $message]);

            throw new BackupException($message, 0, $exception);
        } finally {
            File::deleteDirectory($workDir);
            $lock->release();
        }
    }

    /**
     * The working copy to archive: database snapshot, hard links of the stored images (so files deleted
     * during the run stay readable), the key file and the manifest. Everything stays on the storage volume.
     */
    protected function prepare(string $workDir): void
    {
        File::ensureDirectoryExists($workDir, 0700);

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new BackupException('Backups support the SQLite database only.');
        }
        // A consistent copy while the application keeps reading and writing
        $connection->getPdo()->exec('VACUUM INTO ' . $connection->getPdo()->quote($workDir . '/database.sqlite'));

        $this->linkTree(storage_path('app/public'), $workDir . '/public');
        if (is_file(storage_path('app.key'))) {
            copy(storage_path('app.key'), $workDir . '/app.key');
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($workDir, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $path = substr($file->getPathname(), strlen($workDir) + 1);
                $files[] = ['path' => $path, 'size' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getPathname())];
            }
        }
        usort($files, fn (array $a, array $b) => strcmp($a['path'], $b['path']));

        file_put_contents($workDir . '/manifest.json', json_encode([
            'format' => 1,
            'created_at' => now()->utc()->toIso8601String(),
            'app_version' => substr(SafeHttp::USER_AGENT, strpos(SafeHttp::USER_AGENT, '/') + 1),
            'files' => $files,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Mirror $source into $target with hard links. Hard links need the same volume, so files are copied
     * when linking fails.
     */
    protected function linkTree(string $source, string $target): void
    {
        File::ensureDirectoryExists($target, 0700);
        if (!is_dir($source)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $item) {
            $destination = $target . '/' . substr($item->getPathname(), strlen($source) + 1);
            if ($item->isDir()) {
                File::ensureDirectoryExists($destination, 0700);
            } elseif ($item->isFile() && !@link($item->getPathname(), $destination)) {
                // A file deleted since the listing is simply not part of this backup
                @copy($item->getPathname(), $destination);
            }
        }
    }

    /**
     * Upload the encrypted archive as a ".partial" object, then rename it. A failed attempt removes its
     * partial object; storage errors get a second attempt.
     * @return int The size of the uploaded object
     */
    protected function upload(string $workDir, string $name): int
    {
        $disk = Storage::disk('backups');
        $archive = $this->encryptArchive($workDir);

        for ($attempt = 1; ; $attempt++) {
            $stream = fopen($archive, 'r');
            try {
                $disk->writeStream($name . '.partial', $stream);
            } catch (Throwable $exception) {
                $this->deleteQuietly($disk, $name . '.partial');
                if ($attempt < self::UPLOAD_ATTEMPTS) {
                    Log::warning('Backup upload failed, trying again', ['error' => self::describe($exception)]);
                    continue;
                }
                throw $exception;
            } finally {
                // The S3 client may already have closed it
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $disk->move($name . '.partial', $name);

            return $disk->size($name);
        }
    }

    /**
     * Stream tar -cz of the working copy through the cipher into a file in the working copy's folder. The
     * S3 uploader needs a seekable stream for multipart uploads, which it uses above 16 MB.
     * @return string The path of the encrypted archive
     */
    protected function encryptArchive(string $workDir): string
    {
        $cipher = new BackupCipher((string) config('backups.passphrase'));
        $entries = array_values(array_filter(['manifest.json', 'database.sqlite', 'public', 'app.key'], fn (string $entry) => file_exists($workDir . '/' . $entry)));
        $archive = $workDir . '/backup.tar.gz.enc';

        $errors = tmpfile();
        $tar = proc_open(['tar', '-czf', '-', '-C', $workDir, ...$entries], [1 => ['pipe', 'w'], 2 => $errors], $pipes);
        if ($tar === false) {
            throw new BackupException('Could not start tar.');
        }

        $out = fopen($archive, 'w');
        $copied = stream_copy_to_stream($cipher->encryptingStream($pipes[1]), $out);
        $closed = fclose($out);
        fclose($pipes[1]);
        if (proc_close($tar) !== 0) {
            rewind($errors);
            throw new BackupException('tar failed: ' . trim((string) stream_get_contents($errors)));
        }
        if ($copied === false || !$closed) {
            throw new BackupException('Could not write the encrypted archive.');
        }

        return $archive;
    }

    /**
     * Delete old backups by the retention rules, and partial uploads older than a day.
     */
    protected function applyRetention(): void
    {
        $disk = Storage::disk('backups');
        $names = $disk->files();

        foreach (BackupRetention::toDelete($names, (int) config('backups.keep.daily'), (int) config('backups.keep.weekly'), (int) config('backups.keep.monthly')) as $name) {
            $disk->delete($name);
        }
        foreach ($names as $name) {
            $final = substr($name, 0, -strlen('.partial'));
            if (str_ends_with($name, '.partial') && BackupRetention::timeOf($final) !== null && $disk->lastModified($name) < now()->subDay()->getTimestamp()) {
                $disk->delete($name);
            }
        }
    }

    protected function deleteQuietly(Filesystem $disk, string $name): void
    {
        try {
            $disk->delete($name);
        } catch (Throwable) {
            // The partial object never becomes a backup; retention removes it after a day
        }
    }

    /**
     * The exception's message with its causes, e.g. the storage's own error behind a Flysystem exception.
     */
    protected static function describe(Throwable $exception): string
    {
        $messages = [];
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            $message = trim($current->getMessage());
            if ($message !== '' && !in_array($message, $messages, true)) {
                $messages[] = $message;
            }
        }

        return mb_substr(implode(' ', $messages), 0, 1000);
    }
}
