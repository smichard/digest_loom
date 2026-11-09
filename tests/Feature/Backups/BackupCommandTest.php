<?php

namespace Tests\Feature\Backups;

use App\Backups\BackupCipher;
use App\Backups\BackupCreator;
use App\Backups\BackupRetention;
use App\Models\BackupRun;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\InteractsWithBackupBucket;
use Tests\TestCase;

/**
 * rss:backup on a scratch storage path and SQLite file. The upload tests need the s3 service of
 * docker-compose.testing.yml and are skipped without it.
 */
final class BackupCommandTest extends TestCase
{
    use InteractsWithBackupBucket;

    protected const string PASSPHRASE = 'backup command test passphrase';

    protected string $storage;

    protected function setUp(): void
    {
        parent::setUp();

        // A scratch storage folder with stored images, a key file, a session and a log, and a file database
        $this->storage = sys_get_temp_dir() . '/rss-backup-test-' . bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->storage . '/app/public/thumbs');
        File::ensureDirectoryExists($this->storage . '/app/public/favicons');
        File::ensureDirectoryExists($this->storage . '/framework/sessions');
        File::ensureDirectoryExists($this->storage . '/logs');
        File::ensureDirectoryExists($this->storage . '/database');
        file_put_contents($this->storage . '/app/public/thumbs/a.jpg', random_bytes(5000));
        file_put_contents($this->storage . '/app/public/favicons/b.png', 'png');
        file_put_contents($this->storage . '/app.key', 'base64:testkey');
        file_put_contents($this->storage . '/framework/sessions/s1', 'session');
        file_put_contents($this->storage . '/logs/laravel.log', 'log');
        touch($this->storage . '/database/database.sqlite');
        $this->app->useStoragePath($this->storage);

        config(['database.connections.sqlite.database' => $this->storage . '/database/database.sqlite']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        DB::statement('CREATE TABLE backup_probe (id INTEGER PRIMARY KEY, value TEXT)');
        DB::table('backup_probe')->insert(['value' => 'before']);

        config(['backups.passphrase' => self::PASSPHRASE, 'backups.keep' => ['daily' => 7, 'weekly' => 8, 'monthly' => 6]]);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    /**
     * Download, decrypt and unpack a backup. Returns the folder with its contents.
     */
    protected function unpack(string $name): string
    {
        $archive = $this->storage . '/unpacked.tar.gz';
        $out = fopen($archive, 'w');
        (new BackupCipher(self::PASSPHRASE))->decrypt(Storage::disk('backups')->readStream($name), $out);
        fclose($out);

        $dir = $this->storage . '/unpacked';
        File::ensureDirectoryExists($dir);
        (new Process(['tar', '-xzf', $archive, '-C', $dir]))->mustRun();

        return $dir;
    }

    public function test_backup_is_uploaded_with_name_contents_and_manifest(): void
    {
        $this->useBackupBucket();
        $this->travelTo(now()->setDate(2026, 11, 9)->setTime(3, 30, 5));

        $this->artisan('rss:backup')->assertSuccessful()->expectsOutputToContain('rss-backup-20261109-033005.tar.gz.enc uploaded');

        $this->assertEquals(['rss-backup-20261109-033005.tar.gz.enc'], $this->backupBucketKeys());
        $run = BackupRun::query()->sole();
        $this->assertEquals(BackupRun::SUCCEEDED, $run->status);
        $this->assertEquals('rss-backup-20261109-033005.tar.gz.enc', $run->object_name);
        $this->assertEquals(Storage::disk('backups')->size($run->object_name), $run->size_bytes);

        $dir = $this->unpack($run->object_name);
        $this->assertEquals(file_get_contents($this->storage . '/app/public/thumbs/a.jpg'), file_get_contents($dir . '/public/thumbs/a.jpg'));
        $this->assertEquals('base64:testkey', file_get_contents($dir . '/app.key'));
        $this->assertFileDoesNotExist($dir . '/framework/sessions/s1');
        $this->assertFileDoesNotExist($dir . '/logs/laravel.log');

        $manifest = json_decode(file_get_contents($dir . '/manifest.json'), true);
        $this->assertEquals(1, $manifest['format']);
        $this->assertEquals(['app.key', 'database.sqlite', 'public/favicons/b.png', 'public/thumbs/a.jpg'], array_column($manifest['files'], 'path'));
        foreach ($manifest['files'] as $file) {
            $this->assertEquals($file['sha256'], hash_file('sha256', $dir . '/' . $file['path']), $file['path']);
            $this->assertEquals($file['size'], filesize($dir . '/' . $file['path']));
        }

        $pdo = new \PDO('sqlite:' . $dir . '/database.sqlite');
        $this->assertEquals('ok', $pdo->query('PRAGMA integrity_check')->fetchColumn());
        $this->assertEquals('before', $pdo->query('SELECT value FROM backup_probe')->fetchColumn());
        // The work folder is gone
        $this->assertEquals([], File::directories($this->storage . '/backup-tmp'));
    }

    public function test_consistent_while_in_use(): void
    {
        $this->useBackupBucket();
        // Another process keeps writing while the backup runs, as users starring posts would
        $writer = new Process([PHP_BINARY, '-r', <<<'PHP'
            $pdo = new PDO('sqlite:' . $argv[1], null, null, [PDO::ATTR_TIMEOUT => 30]);
            $end = microtime(true) + 3;
            for ($i = 0; microtime(true) < $end; $i++) {
                $pdo->exec("INSERT INTO backup_probe (value) VALUES ('row $i')");
            }
            PHP, $this->storage . '/database/database.sqlite']);
        $writer->start();
        usleep(300000);

        $this->artisan('rss:backup')->assertSuccessful();
        $writer->wait();

        $dir = $this->unpack(BackupRun::query()->sole()->object_name);
        $pdo = new \PDO('sqlite:' . $dir . '/database.sqlite');
        $this->assertEquals('ok', $pdo->query('PRAGMA integrity_check')->fetchColumn());
        $copied = (int) $pdo->query('SELECT COUNT(*) FROM backup_probe')->fetchColumn();
        $this->assertGreaterThan(1, $copied);
        $this->assertLessThanOrEqual((int) DB::table('backup_probe')->count(), $copied);
    }

    public function test_overlap(): void
    {
        $this->useBackupBucket();
        $lock = Cache::lock(BackupCreator::LOCK, 60);
        $lock->get();

        $this->artisan('rss:backup')->assertFailed()->expectsOutput('A backup is already running.');

        $lock->release();
        $this->assertEquals([], $this->backupBucketKeys());
        $this->assertEquals(0, BackupRun::query()->count());
    }

    public function test_failed_upload(): void
    {
        $this->useBackupBucket();
        config(['filesystems.disks.backups.secret' => 'wrong-secret']);
        Storage::forgetDisk('backups');
        Log::spy();

        $this->artisan('rss:backup')->assertFailed();

        $run = BackupRun::query()->sole();
        $this->assertEquals(BackupRun::FAILED, $run->status);
        $this->assertStringContainsString('Unable to write file', $run->error);
        // The storage's own reason behind the Flysystem message
        $this->assertMatchesRegularExpression('/SignatureDoesNotMatch|AccessDenied|InvalidAccessKeyId|403/', $run->error);
        Log::shouldHaveReceived('warning')->with('Backup failed', \Mockery::on(fn ($context) => str_contains($context['error'], 'Unable to write file')));
        $this->assertEquals([], array_filter($this->backupBucketKeys(), fn ($key) => BackupRetention::timeOf($key) !== null));
    }

    public function test_retention_keeps_foreign_objects(): void
    {
        $this->useBackupBucket();
        $this->travelTo(now()->setDate(2026, 11, 11)->setTime(3, 30, 0));
        $disk = Storage::disk('backups');
        // Ten earlier dailies from Mon Nov 1 to Tue Nov 10, a foreign file and a stale partial upload
        for ($day = 1; $day <= 10; $day++) {
            $disk->put(sprintf('rss-backup-202611%02d-033000.tar.gz.enc', $day), 'old');
        }
        $disk->put('notes.txt', 'keep me');

        $this->artisan('rss:backup')->assertSuccessful();

        $keys = $this->backupBucketKeys();
        $this->assertContains('notes.txt', $keys);
        // 7 newest (Nov 5-11), plus Sun Nov 1 as newest of ISO week 44
        $this->assertEqualsCanonicalizing([
            'notes.txt',
            'rss-backup-20261101-033000.tar.gz.enc',
            'rss-backup-20261105-033000.tar.gz.enc',
            'rss-backup-20261106-033000.tar.gz.enc',
            'rss-backup-20261107-033000.tar.gz.enc',
            'rss-backup-20261108-033000.tar.gz.enc',
            'rss-backup-20261109-033000.tar.gz.enc',
            'rss-backup-20261110-033000.tar.gz.enc',
            'rss-backup-20261111-033000.tar.gz.enc',
        ], $keys);
    }

    public function test_stale_partial_uploads_are_removed(): void
    {
        $this->useBackupBucket();
        $disk = Storage::disk('backups');
        $disk->put('rss-backup-20261101-033000.tar.gz.enc.partial', 'left by a crash');
        $disk->put('notes.partial', 'not ours');

        // Same day: a partial could still belong to a running upload
        $this->artisan('rss:backup')->assertSuccessful();
        $this->assertContains('rss-backup-20261101-033000.tar.gz.enc.partial', $this->backupBucketKeys());

        $this->travel(2)->days();
        $this->artisan('rss:backup')->assertSuccessful();

        $keys = $this->backupBucketKeys();
        $this->assertNotContains('rss-backup-20261101-033000.tar.gz.enc.partial', $keys);
        $this->assertContains('notes.partial', $keys);
    }

    public function test_not_configured(): void
    {
        config(['backups.s3.bucket' => null, 'backups.s3.key' => null, 'backups.s3.secret' => null, 'backups.passphrase' => null]);

        $this->artisan('rss:backup')->assertFailed()->expectsOutputToContain('Backups are not configured.');

        $this->assertEquals(0, BackupRun::query()->count());
    }

    public function test_passphrase_missing(): void
    {
        config(['backups.s3.bucket' => 'b', 'backups.s3.key' => 'k', 'backups.s3.secret' => 's', 'backups.passphrase' => null]);

        $this->artisan('rss:backup')->assertFailed()->expectsOutputToContain('Missing: BACKUP_PASSPHRASE.');

        $run = BackupRun::query()->sole();
        $this->assertEquals(BackupRun::FAILED, $run->status);
        $this->assertStringContainsString('BACKUP_PASSPHRASE', $run->error);
    }
}
