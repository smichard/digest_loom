<?php

namespace App\Console\Commands;

use App\Backups\BackupException;
use App\Backups\BackupReader;
use App\Backups\Backups;
use App\Models\BackupRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupVerifyCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:backup:verify {backup=latest : The backup name, or "latest"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Download, decrypt and check a backup without touching the live data';

    /**
     * Execute the console command.
     */
    public function handle(BackupReader $reader): int
    {
        if (!Backups::supported()) {
            $this->error(Backups::NEEDS_SQLITE);
            return self::FAILURE;
        }
        if (!Backups::requested()) {
            $this->error('Backups are not configured. Set ' . implode(', ', Backups::missingSettings()) . '.');
            return self::FAILURE;
        }

        $run = BackupRun::start(BackupRun::VERIFY);
        $workDir = storage_path('verify-tmp/' . bin2hex(random_bytes(8)));
        $name = $this->argument('backup');
        try {
            Backups::ensureConfigured();
            $name = $reader->resolve($name);
            $reader->unpackAndVerify($name, $workDir);
            $run->succeed($name, Storage::disk('backups')->size($name));
        } catch (Throwable $exception) {
            $message = $exception instanceof BackupException ? $exception->getMessage() : 'Verification failed: ' . $exception->getMessage();
            $run->update(['object_name' => $name]);
            $run->fail($message);
            Log::warning('Backup verification failed', ['backup' => $name, 'error' => $message]);
            $this->error($message);

            return self::FAILURE;
        } finally {
            File::deleteDirectory($workDir);
        }

        $this->info("Backup {$name} is complete and readable.");

        return self::SUCCESS;
    }
}
