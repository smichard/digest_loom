<?php

namespace App\Config;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Where stored thumbnails and favicons are linked when they live in a bucket (PUBLIC_STORAGE_DISK=s3). Without one,
 * callers keep their site links: storage/ on pages, asset() in the starred feed, APP_URL in mail.
 */
final class PublicStorage
{
    /**
     * The public address of the stored file, or null without a bucket. An empty path gives the bucket's base address.
     */
    public static function bucketUrl(string $path): ?string
    {
        if (config('filesystems.disks.public.driver') !== 's3') {
            return null;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        return $disk->url($path);
    }
}
