<?php

namespace App\Console\Commands;

use App\Backups\BackupReader;
use App\Backups\Backups;
use Illuminate\Console\Command;
use Throwable;

class BackupListCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:backup:list';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List the stored backups, newest first';

    /**
     * Execute the console command.
     */
    public function handle(BackupReader $reader): int
    {
        // Only lists the bucket, so it works on PostgreSQL too, for backups made before a move
        if (Backups::missingSettings() !== []) {
            $this->error('Backups are not configured. Set ' . implode(', ', Backups::missingSettings()) . '.');
            return self::FAILURE;
        }

        try {
            $backups = $reader->list();
        } catch (Throwable $exception) {
            $this->error('The backups could not be listed: ' . $exception->getMessage());
            return self::FAILURE;
        }

        if ($backups === []) {
            $this->info('There are no backups yet.');
            return self::SUCCESS;
        }

        $this->table(['Name', 'Size', 'Created'], array_map(
            fn (string $name, array $backup) => [$name, self::size($backup['size']), $backup['time']->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s T')],
            array_keys($backups),
            $backups,
        ));

        return self::SUCCESS;
    }

    /**
     * A size like "4.6 KB". Laravel's Number::fileSize() needs the intl extension, which the image doesn't have.
     */
    public static function size(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $unit = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return $unit === 0 ? "{$bytes} B" : sprintf('%.1f %s', $value, $units[$unit]);
    }
}
