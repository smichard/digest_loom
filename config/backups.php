<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Offsite Backups
    |--------------------------------------------------------------------------
    |
    | Encrypted backups to S3-compatible object storage. Backups run only when
    | the bucket, the access key, the secret and the passphrase are all set.
    | Without the passphrase the backups can't be read, so keep it away from
    | the server. The endpoint is empty for AWS, or e.g.
    | https://fsn1.your-objectstorage.com for Hetzner Object Storage.
    |
    */

    's3' => [
        'endpoint' => env('BACKUP_S3_ENDPOINT'),
        'region' => env('BACKUP_S3_REGION', 'us-east-1'),
        'bucket' => env('BACKUP_S3_BUCKET'),
        'key' => env('BACKUP_S3_KEY'),
        'secret' => env('BACKUP_S3_SECRET'),
        'prefix' => env('BACKUP_S3_PREFIX', ''),
    ],

    'passphrase' => env('BACKUP_PASSPHRASE'),

    // Daily backup time (HH:MM, container time zone); the weekly verification runs an hour later on Sundays
    'time' => env('BACKUP_TIME', '03:30'),

    // Kept: the newest daily backups, the newest per ISO week and the newest per month
    'keep' => [
        'daily' => (int) env('BACKUP_KEEP_DAILY', 7),
        'weekly' => (int) env('BACKUP_KEEP_WEEKLY', 8),
        'monthly' => (int) env('BACKUP_KEEP_MONTHLY', 6),
    ],

];
