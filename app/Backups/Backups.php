<?php

namespace App\Backups;

/**
 * Whether offsite backups are set up. They are opt-in: without any backup setting nothing runs,
 * with only some of them a backup fails and names what is missing. They copy the SQLite file, so on PostgreSQL they
 * are neither scheduled nor offered, whatever is set.
 */
class Backups
{
    // The settings a backup can't run without, by environment variable
    protected const array REQUIRED = [
        'BACKUP_S3_BUCKET' => 'backups.s3.bucket',
        'BACKUP_S3_KEY' => 'backups.s3.key',
        'BACKUP_S3_SECRET' => 'backups.s3.secret',
        'BACKUP_PASSPHRASE' => 'backups.passphrase',
    ];

    public const string NEEDS_SQLITE = "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.";

    public static function configured(): bool
    {
        return self::supported() && self::missingSettings() === [];
    }

    /**
     * At least one required setting is set, so the operator meant to turn backups on.
     */
    public static function requested(): bool
    {
        return self::supported() && count(self::missingSettings()) < count(self::REQUIRED);
    }

    /**
     * The application runs on SQLite. Read from the configuration, without connecting.
     */
    public static function supported(): bool
    {
        return config('database.connections.' . config('database.default') . '.driver') === 'sqlite';
    }

    /**
     * The environment variables of the required settings that are not set.
     * @return string[]
     */
    public static function missingSettings(): array
    {
        return array_keys(array_filter(self::REQUIRED, fn (string $key) => trim((string) config($key)) === ''));
    }

    /**
     * @throws BackupException when a required setting is missing
     */
    public static function ensureConfigured(): void
    {
        $missing = self::missingSettings();
        if ($missing !== []) {
            throw new BackupException('Backups are not fully configured. Missing: ' . implode(', ', $missing) . '.');
        }
    }
}
