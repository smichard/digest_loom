<?php

namespace App\Backups;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Finds stored backups, and downloads, decrypts, unpacks and checks one in a folder of its own,
 * without touching the live data.
 */
class BackupReader
{
    /**
     * The stored backups, newest first, as name => [time, size].
     * @return array<string, array{time: Carbon, size: int}>
     */
    public function list(): array
    {
        $disk = Storage::disk('backups');
        $backups = [];
        foreach ($disk->files() as $name) {
            $time = BackupRetention::timeOf($name);
            if ($time !== null) {
                $backups[$name] = ['time' => $time, 'size' => $disk->size($name)];
            }
        }
        uasort($backups, fn (array $a, array $b) => $b['time']->getTimestamp() <=> $a['time']->getTimestamp());

        return $backups;
    }

    /**
     * The name of a stored backup: the given one, or the newest for "latest".
     * @throws BackupException when there is no such backup
     */
    public function resolve(string $name): string
    {
        $backups = $this->list();
        if ($name === 'latest') {
            $latest = array_key_first($backups);
            if ($latest === null) {
                throw new BackupException('There are no backups yet.');
            }
            return $latest;
        }
        if (!isset($backups[$name])) {
            throw new BackupException("There is no backup named {$name}.");
        }

        return $name;
    }

    /**
     * Download, decrypt and unpack the backup into $dir, then check every file against the manifest
     * and the database's integrity. The folder is left for the caller; it is deleted on failure.
     * @return array<string, mixed> The manifest
     * @throws BackupException
     */
    public function unpackAndVerify(string $name, string $dir): array
    {
        File::ensureDirectoryExists($dir, 0700);
        try {
            $archive = $dir . '/backup.tar.gz';
            $out = fopen($archive, 'w');
            $in = Storage::disk('backups')->readStream($name);
            try {
                (new BackupCipher((string) config('backups.passphrase')))->decrypt($in, $out);
            } finally {
                fclose($out);
                if (is_resource($in)) {
                    fclose($in);
                }
            }

            $contents = $dir . '/contents';
            File::ensureDirectoryExists($contents, 0700);
            $tar = new Process(['tar', '-xzf', $archive, '-C', $contents]);
            $tar->setTimeout(null)->run();
            unlink($archive);
            if (!$tar->isSuccessful()) {
                throw new BackupException('The backup archive could not be unpacked: ' . trim($tar->getErrorOutput()));
            }

            return $this->verify($contents);
        } catch (Throwable $exception) {
            File::deleteDirectory($dir);
            throw $exception instanceof BackupException ? $exception : new BackupException($exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @return array<string, mixed>
     * @throws BackupException
     */
    protected function verify(string $contents): array
    {
        $manifest = json_decode((string) @file_get_contents($contents . '/manifest.json'), true);
        if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1 || !is_array($manifest['files'] ?? null)) {
            throw new BackupException('The backup has no valid manifest.');
        }

        foreach ($manifest['files'] as $file) {
            $path = $contents . '/' . $file['path'];
            if (str_contains($file['path'], '..') || !is_file($path) || filesize($path) !== $file['size'] || hash_file('sha256', $path) !== $file['sha256']) {
                throw new BackupException("Checksum mismatch: {$file['path']}");
            }
        }

        if (!is_file($contents . '/database.sqlite')) {
            throw new BackupException('The backup contains no database.');
        }
        $pdo = new PDO('sqlite:' . $contents . '/database.sqlite');
        $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
        $pdo = null;
        if ($integrity !== 'ok') {
            throw new BackupException("The backup's database failed the integrity check: {$integrity}");
        }

        return $manifest;
    }
}
