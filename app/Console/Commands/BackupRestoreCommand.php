<?php

namespace App\Console\Commands;

use App\Backups\BackupException;
use App\Backups\BackupReader;
use App\Backups\BackupRestorer;
use App\Backups\Backups;
use Illuminate\Console\Command;

class BackupRestoreCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:backup:restore {backup : The backup name, or "latest"} {--force : Restore without asking}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Replace the database, stored images and key file with a backup, after checking it';

    /**
     * Execute the console command.
     */
    public function handle(BackupReader $reader, BackupRestorer $restorer): int
    {
        if (!Backups::supported()) {
            $this->error(Backups::NEEDS_SQLITE);
            return self::FAILURE;
        }
        if (!Backups::configured()) {
            $this->error('Backups are not configured. Set ' . implode(', ', Backups::missingSettings()) . '.');
            return self::FAILURE;
        }

        try {
            $name = $reader->resolve($this->argument('backup'));
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        if (!$this->option('force') && !$this->confirm("Restore {$name}? This replaces the database and the stored images of this installation.")) {
            $this->info('Nothing was changed.');
            return self::FAILURE;
        }

        $this->info("Checking {$name} before changing anything…");
        try {
            $result = $restorer->restore($name);
        } catch (BackupException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->info("Restored {$name}.");
        $this->line("The replaced data is in {$result['pre_restore']}. Delete it once everything works.");
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
