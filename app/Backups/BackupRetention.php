<?php

namespace App\Backups;

use Illuminate\Support\Carbon;

/**
 * Which backups to keep: the newest N, the newest of each of the newest W ISO weeks and the newest of each
 * of the newest M months. Only names in this application's backup format are ever considered.
 */
class BackupRetention
{
    public const string NAME_PATTERN = '/^rss-backup-(\d{8}-\d{6})\.tar\.gz\.enc$/';

    /**
     * The backup name for a creation time, in UTC.
     */
    public static function nameFor(Carbon $time): string
    {
        return 'rss-backup-' . $time->copy()->utc()->format('Ymd-His') . '.tar.gz.enc';
    }

    /**
     * The creation time encoded in a backup name, or null for any other object name.
     */
    public static function timeOf(string $name): ?Carbon
    {
        if (!preg_match(self::NAME_PATTERN, $name, $match)) {
            return null;
        }
        $time = Carbon::createFromFormat('Ymd-His', $match[1], 'UTC');

        return $time ?: null;
    }

    /**
     * The backups among $names to delete. Names that are not backups are never returned.
     * @param string[] $names
     * @return string[]
     */
    public static function toDelete(array $names, int $daily, int $weekly, int $monthly): array
    {
        $backups = [];
        foreach ($names as $name) {
            $time = self::timeOf($name);
            if ($time !== null) {
                $backups[$name] = $time;
            }
        }
        // Newest first
        uasort($backups, fn (Carbon $a, Carbon $b) => $b->getTimestamp() <=> $a->getTimestamp());

        $keep = array_slice(array_keys($backups), 0, max(0, $daily));
        $keep = [...$keep, ...self::newestPerPeriod($backups, 'o-W', $weekly), ...self::newestPerPeriod($backups, 'Y-m', $monthly)];

        return array_values(array_diff(array_keys($backups), $keep));
    }

    /**
     * The newest backup of each of the newest $count periods.
     * @param array<string, Carbon> $backups newest first
     * @return string[]
     */
    protected static function newestPerPeriod(array $backups, string $periodFormat, int $count): array
    {
        $newest = [];
        foreach ($backups as $name => $time) {
            $period = $time->format($periodFormat);
            if (!isset($newest[$period])) {
                if (count($newest) >= $count) {
                    break;
                }
                $newest[$period] = $name;
            }
        }

        return array_values($newest);
    }
}
