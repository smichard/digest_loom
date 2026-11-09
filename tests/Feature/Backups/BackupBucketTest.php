<?php

namespace Tests\Feature\Backups;

use Illuminate\Support\Facades\Storage;
use Tests\InteractsWithBackupBucket;
use Tests\TestCase;

/**
 * The S3 test helper itself: needs the s3 service of docker-compose.testing.yml, skipped otherwise.
 */
final class BackupBucketTest extends TestCase
{
    use InteractsWithBackupBucket;

    public function test_helper_creates_and_empties_a_bucket(): void
    {
        $bucket = $this->useBackupBucket();
        $this->assertStringStartsWith('rss-test-', $bucket);
        $this->assertEquals([], $this->backupBucketKeys());

        Storage::disk('backups')->put('rss-backup-20261109-033000.tar.gz.enc', 'encrypted');
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, str_repeat('x', 1024));
        rewind($stream);
        Storage::disk('backups')->writeStream('nested/other.bin', $stream);

        $this->assertEqualsCanonicalizing(['rss-backup-20261109-033000.tar.gz.enc', 'nested/other.bin'], $this->backupBucketKeys());
        $this->assertEquals('encrypted', Storage::disk('backups')->get('rss-backup-20261109-033000.tar.gz.enc'));

        $this->emptyBackupBucket();
        $this->assertEquals([], $this->backupBucketKeys());
    }

    public function test_wrong_credentials_are_refused(): void
    {
        $this->useBackupBucket();
        config(['filesystems.disks.backups.secret' => 'wrong-secret']);
        Storage::forgetDisk('backups');

        $this->expectException(\League\Flysystem\UnableToWriteFile::class);
        Storage::disk('backups')->put('probe.txt', 'x');
    }
}
