<?php

namespace Tests;

use Aws\S3\S3Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Backup tests against real S3-compatible storage: the `s3` service of docker-compose.testing.yml.
 * They are skipped unless BACKUP_TEST_S3_ENDPOINT (e.g. http://localhost:8333) is reachable.
 * Each test gets its own bucket, which is emptied and deleted afterwards.
 */
trait InteractsWithBackupBucket
{
    protected ?string $backupBucket = null;

    /**
     * Point the `backups` disk at a new, empty bucket, or skip the test without storage.
     */
    protected function useBackupBucket(): string
    {
        $endpoint = (string) getenv('BACKUP_TEST_S3_ENDPOINT');
        if ($endpoint === '' || !$this->backupStorageReachable($endpoint)) {
            $this->markTestSkipped('S3 test storage not available. Start the s3 service of docker-compose.testing.yml and set BACKUP_TEST_S3_ENDPOINT.');
        }

        $this->backupBucket = 'rss-test-' . Str::lower(Str::random(12));
        config([
            'backups.s3.endpoint' => $endpoint,
            'backups.s3.bucket' => $this->backupBucket,
            'backups.s3.key' => getenv('BACKUP_TEST_S3_KEY') ?: 'rss-test-key',
            'backups.s3.secret' => getenv('BACKUP_TEST_S3_SECRET') ?: 'rss-test-secret',
            'backups.s3.region' => 'us-east-1',
            'filesystems.disks.backups.endpoint' => $endpoint,
            'filesystems.disks.backups.use_path_style_endpoint' => true,
            'filesystems.disks.backups.bucket' => $this->backupBucket,
            'filesystems.disks.backups.key' => getenv('BACKUP_TEST_S3_KEY') ?: 'rss-test-key',
            'filesystems.disks.backups.secret' => getenv('BACKUP_TEST_S3_SECRET') ?: 'rss-test-secret',
            'filesystems.disks.backups.region' => 'us-east-1',
            'filesystems.disks.backups.root' => '',
        ]);
        Storage::forgetDisk('backups');

        $this->backupS3Client()->createBucket(['Bucket' => $this->backupBucket]);
        $this->beforeApplicationDestroyed(fn () => $this->dropBackupBucket());

        return $this->backupBucket;
    }

    /**
     * Delete every object in the test bucket, also ones outside the configured prefix.
     */
    protected function emptyBackupBucket(): void
    {
        $client = $this->backupS3Client();
        foreach ($client->getPaginator('ListObjectsV2', ['Bucket' => $this->backupBucket]) as $page) {
            foreach ($page['Contents'] ?? [] as $object) {
                $client->deleteObject(['Bucket' => $this->backupBucket, 'Key' => $object['Key']]);
            }
        }
    }

    /**
     * @return string[] Every key in the test bucket
     */
    protected function backupBucketKeys(): array
    {
        $keys = [];
        foreach ($this->backupS3Client()->getPaginator('ListObjectsV2', ['Bucket' => $this->backupBucket]) as $page) {
            foreach ($page['Contents'] ?? [] as $object) {
                $keys[] = $object['Key'];
            }
        }

        return $keys;
    }

    protected function backupS3Client(): S3Client
    {
        return new S3Client([
            'version' => 'latest',
            'region' => 'us-east-1',
            'endpoint' => config('backups.s3.endpoint'),
            'use_path_style_endpoint' => true,
            'credentials' => ['key' => config('backups.s3.key'), 'secret' => config('backups.s3.secret')],
        ]);
    }

    protected function dropBackupBucket(): void
    {
        if ($this->backupBucket === null) {
            return;
        }
        $this->emptyBackupBucket();
        $this->backupS3Client()->deleteBucket(['Bucket' => $this->backupBucket]);
        $this->backupBucket = null;
    }

    protected function backupStorageReachable(string $endpoint): bool
    {
        $host = parse_url($endpoint, PHP_URL_HOST);
        $port = parse_url($endpoint, PHP_URL_PORT) ?? (str_starts_with($endpoint, 'https:') ? 443 : 80);
        if (!is_string($host)) {
            return false;
        }

        $socket = @fsockopen($host, $port, $errorCode, $errorMessage, 1.0);
        if ($socket === false) {
            return false;
        }
        fclose($socket);

        return true;
    }
}
