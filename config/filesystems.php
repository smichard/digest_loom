<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been set up for each driver as an example of the required values.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
        ],

        // Thumbnails and favicons: the storage volume, or with PUBLIC_STORAGE_DISK=s3 a bucket that everyone can
        // read, such as Cloud Storage through its S3 API with HMAC keys. No per-object ACL is sent or read
        // (omit_acl, see AppServiceProvider), since Cloud Storage refuses them on buckets with uniform access.
        'public' => env('PUBLIC_STORAGE_DISK', 'local') === 's3' ? [
            'driver' => 's3',
            'key' => env('PUBLIC_STORAGE_KEY'),
            'secret' => env('PUBLIC_STORAGE_SECRET'),
            'region' => 'auto',
            'bucket' => env('PUBLIC_STORAGE_BUCKET'),
            'endpoint' => env('PUBLIC_STORAGE_ENDPOINT', 'https://storage.googleapis.com'),
            'use_path_style_endpoint' => true,
            'omit_acl' => true,
            'retain_visibility' => false,
            'url' => env('PUBLIC_STORAGE_URL', rtrim((string) env('PUBLIC_STORAGE_ENDPOINT', 'https://storage.googleapis.com'), '/') . '/' . env('PUBLIC_STORAGE_BUCKET')),
            'throw' => false,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],

        // Offsite backups (config/backups.php). Path-style addressing for every custom endpoint, which
        // MinIO needs and Hetzner, Backblaze and others accept
        'backups' => [
            'driver' => 's3',
            'key' => env('BACKUP_S3_KEY'),
            'secret' => env('BACKUP_S3_SECRET'),
            'region' => env('BACKUP_S3_REGION', 'us-east-1'),
            'bucket' => env('BACKUP_S3_BUCKET'),
            'endpoint' => env('BACKUP_S3_ENDPOINT'),
            'use_path_style_endpoint' => (bool) env('BACKUP_S3_ENDPOINT'),
            'root' => env('BACKUP_S3_PREFIX', ''),
            'throw' => true,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
