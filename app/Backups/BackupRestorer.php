<?php

namespace App\Backups;

use App\Models\BackupRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Restores a backup: verifies it completely first, then swaps in its database, stored images and key file
 * under maintenance mode, runs pending migrations and keeps the replaced data in a pre-restore folder.
 */
class BackupRestorer
{
    /** @var array<int, array{string, string}> Renames done so far, to undo them on failure */
    protected array $moves = [];

    public function __construct(
        protected BackupReader $reader,
    ) {
    }

    /**
     * @return array{pre_restore: string, key_restored: bool, warnings: string[]}
     * @throws BackupException The run is recorded, and the live data is unchanged or put back
     */
    public function restore(string $name): array
    {
        $lock = Cache::lock(BackupCreator::LOCK, 7200);
        if (!$lock->get()) {
            throw new BackupException('A backup or restore is already running.');
        }

        $startedAt = now();
        $workDir = storage_path('restore-tmp/' . bin2hex(random_bytes(8)));
        $this->moves = [];
        try {
            Backups::ensureConfigured();
            $database = (string) config('database.connections.sqlite.database');
            if (DB::connection()->getDriverName() !== 'sqlite' || $database === ':memory:') {
                throw new BackupException('Restores need the SQLite database file.');
            }
            // Everything is checked before the first change
            $this->reader->unpackAndVerify($name, $workDir);
        } catch (Throwable $exception) {
            File::deleteDirectory($workDir);
            $lock->release();
            $this->recordFailure($startedAt, $name, $exception);
            throw $exception instanceof BackupException ? $exception : new BackupException($exception->getMessage(), 0, $exception);
        }

        $contents = $workDir . '/contents';
        $preRestore = storage_path('pre-restore-' . now()->format('Ymd-His'));
        $warnings = [];
        $keyRestored = false;
        File::ensureDirectoryExists(storage_path('framework'));
        Artisan::call('down', ['--retry' => 60]);
        try {
            File::ensureDirectoryExists($preRestore, 0700);
            DB::disconnect();

            foreach (['', '-wal', '-shm'] as $suffix) {
                $this->moveIfExists($database . $suffix, $preRestore . '/database.sqlite' . $suffix);
            }
            $this->move($contents . '/database.sqlite', $database);
            $this->moveIfExists(storage_path('app/public'), $preRestore . '/public');
            File::ensureDirectoryExists(storage_path('app'));
            $this->moveIfExists($contents . '/public', storage_path('app/public'));

            // A key file in storage means the installation generated its key; with APP_KEY set by the
            // operator there is none, and the backup's key is only kept next to the pre-restore copy
            if (is_file($contents . '/app.key')) {
                if (is_file(storage_path('app.key'))) {
                    $differs = trim((string) file_get_contents(storage_path('app.key'))) !== trim((string) file_get_contents($contents . '/app.key'));
                    $this->move(storage_path('app.key'), $preRestore . '/app.key');
                    $this->move($contents . '/app.key', storage_path('app.key'));
                    $keyRestored = true;
                    if ($differs) {
                        $warnings[] = 'The application key was restored. Restart the container so it is used.';
                    }
                } else {
                    copy($contents . '/app.key', $preRestore . '/app.key.from-backup');
                    $warnings[] = 'This installation sets APP_KEY, so the key file of the backup was not restored. Saved API keys are only readable if APP_KEY equals ' . $preRestore . '/app.key.from-backup.';
                }
            }

            DB::purge();
            if (Artisan::call('migrate', ['--force' => true]) !== 0) {
                throw new BackupException('Migrations failed after the restore: ' . trim(Artisan::output()));
            }
        } catch (Throwable $exception) {
            $this->undo();
            DB::purge();
            Artisan::call('up');
            File::deleteDirectory($workDir);
            $lock->release();
            $this->recordFailure($startedAt, $name, $exception);
            throw $exception instanceof BackupException ? $exception : new BackupException($exception->getMessage(), 0, $exception);
        }

        Artisan::call('up');
        File::deleteDirectory($workDir);
        $lock->release();
        // The snapshot was taken while the backup that made it was still running: that run is this backup
        BackupRun::query()->where('status', BackupRun::RUNNING)->where('kind', BackupRun::BACKUP)
            ->update(['status' => BackupRun::SUCCEEDED, 'object_name' => $name, 'finished_at' => BackupRetention::timeOf($name)]);
        BackupRun::query()->where('status', BackupRun::RUNNING)
            ->update(['status' => BackupRun::FAILED, 'finished_at' => now(), 'error' => 'Still running when the restored backup was made.']);
        // Recorded in the restored database, which is the live one now
        BackupRun::query()->create([
            'kind' => BackupRun::RESTORE,
            'status' => BackupRun::SUCCEEDED,
            'started_at' => $startedAt,
            'finished_at' => now(),
            'object_name' => $name,
        ]);

        return ['pre_restore' => $preRestore, 'key_restored' => $keyRestored, 'warnings' => $warnings];
    }

    protected function move(string $from, string $to): void
    {
        if (!@rename($from, $to)) {
            throw new BackupException("Could not move {$from} to {$to}.");
        }
        $this->moves[] = [$from, $to];
    }

    protected function moveIfExists(string $from, string $to): void
    {
        if (file_exists($from)) {
            $this->move($from, $to);
        }
    }

    /**
     * Put everything back where it was, newest rename first.
     */
    protected function undo(): void
    {
        DB::disconnect();
        foreach (array_reverse($this->moves) as [$from, $to]) {
            if (file_exists($from)) {
                // Something new took the old place: set it aside instead of deleting anything
                @rename($from, $from . '.failed-restore-' . bin2hex(random_bytes(4)));
            }
            @rename($to, $from);
        }
        $this->moves = [];
    }

    protected function recordFailure(Carbon $startedAt, string $name, Throwable $exception): void
    {
        Log::warning('Backup restore failed', ['backup' => $name, 'error' => $exception->getMessage()]);
        try {
            BackupRun::query()->create([
                'kind' => BackupRun::RESTORE,
                'status' => BackupRun::FAILED,
                'started_at' => $startedAt,
                'finished_at' => now(),
                'object_name' => $name,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);
        } catch (Throwable) {
            // The failure is logged; a database that can't take the record shouldn't hide the restore error
        }
    }
}
