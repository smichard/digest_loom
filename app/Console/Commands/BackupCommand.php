<?php

namespace App\Console\Commands;

use App\Backups\BackupCreator;
use App\Backups\BackupException;
use App\Backups\Backups;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Make an encrypted backup of the database, stored images and key file, upload it and apply retention';

    /**
     * Execute the console command.
     */
    public function handle(BackupCreator $creator): int
    {
        if (!Backups::supported()) {
            $this->error(Backups::NEEDS_SQLITE);
            return self::FAILURE;
        }
        if (!Backups::requested()) {
            $this->error('Backups are not configured. Set ' . implode(', ', Backups::missingSettings()) . '.');
            return self::FAILURE;
        }

        try {
            $run = $creator->run();
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->info("Backup {$run->object_name} uploaded (" . number_format((int) $run->size_bytes) . ' bytes).');

        return self::SUCCESS;
    }
}
