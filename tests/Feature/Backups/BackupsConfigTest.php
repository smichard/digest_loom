<?php

namespace Tests\Feature\Backups;

use App\Backups\BackupException;
use App\Backups\Backups;
use App\Models\BackupRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class BackupsConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function configureS3(): void
    {
        config([
            'backups.s3.bucket' => 'rss-backups',
            'backups.s3.key' => 'access-key',
            'backups.s3.secret' => 'secret-key',
        ]);
    }

    public function test_postgresql(): void
    {
        $this->configureS3();
        config(['backups.passphrase' => 'a long passphrase']);
        // Backups read the driver from the configuration; the test's open connection keeps working
        config(['database.connections.' . config('database.default') . '.driver' => 'pgsql']);
        Storage::fake('backups');

        $this->assertFalse(Backups::supported());
        $this->assertFalse(Backups::configured());
        $this->assertFalse(Backups::requested());
        foreach (['rss:backup', 'rss:backup:verify', 'rss:backup:restore latest'] as $command) {
            $this->artisan($command)->expectsOutput(Backups::NEEDS_SQLITE)->assertFailed();
        }
        $this->assertSame([], Storage::disk('backups')->allFiles());
        $this->assertSame(0, BackupRun::query()->count());

        // Listing only reads the bucket
        $this->artisan('rss:backup:list')->expectsOutput('There are no backups yet.')->assertSuccessful();
    }

    public function test_not_configured(): void
    {
        config(['backups.s3.bucket' => null, 'backups.s3.key' => null, 'backups.s3.secret' => null, 'backups.passphrase' => null]);

        $this->assertFalse(Backups::configured());
        $this->assertFalse(Backups::requested());
        $this->assertEquals(['BACKUP_S3_BUCKET', 'BACKUP_S3_KEY', 'BACKUP_S3_SECRET', 'BACKUP_PASSPHRASE'], Backups::missingSettings());
    }

    public function test_passphrase_missing(): void
    {
        $this->skipUnlessBackupsSupported();
        $this->configureS3();
        config(['backups.passphrase' => '  ']);

        $this->assertFalse(Backups::configured());
        $this->assertTrue(Backups::requested());
        $this->assertEquals(['BACKUP_PASSPHRASE'], Backups::missingSettings());

        // What a backup run does with it: a failed run that names the missing setting
        $run = BackupRun::start(BackupRun::BACKUP);
        try {
            Backups::ensureConfigured();
            $this->fail('A backup without passphrase must not start.');
        } catch (BackupException $exception) {
            $run->fail($exception->getMessage());
        }

        $run->refresh();
        $this->assertEquals(BackupRun::FAILED, $run->status);
        $this->assertEquals('Backups are not fully configured. Missing: BACKUP_PASSPHRASE.', $run->error);
        $this->assertNotNull($run->finished_at);
    }

    public function test_fully_configured(): void
    {
        $this->skipUnlessBackupsSupported();
        $this->configureS3();
        config(['backups.passphrase' => 'correct horse battery staple']);

        $this->assertTrue(Backups::configured());
        $this->assertEquals([], Backups::missingSettings());
        Backups::ensureConfigured();
    }

    public function test_defaults(): void
    {
        $this->assertEquals('03:30', config('backups.time'));
        $this->assertEquals(['daily' => 7, 'weekly' => 8, 'monthly' => 6], config('backups.keep'));
        $this->assertTrue(config('filesystems.disks.backups.throw'));
    }

    public function test_succeeded_run_records_object_and_size(): void
    {
        $run = BackupRun::start(BackupRun::BACKUP);
        $this->assertEquals(BackupRun::RUNNING, $run->fresh()->status);

        $run->succeed('rss-backup-20261109-033000.tar.gz.enc', 12345);

        $run->refresh();
        $this->assertEquals(BackupRun::SUCCEEDED, $run->status);
        $this->assertEquals('rss-backup-20261109-033000.tar.gz.enc', $run->object_name);
        $this->assertEquals(12345, $run->size_bytes);
    }
}
