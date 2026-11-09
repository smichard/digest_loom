<?php

namespace Tests\Feature\Backups;

use App\Console\Commands\BackupListCommand;
use App\Models\BackupRun;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\InteractsWithBackupBucket;
use Tests\TestCase;

/**
 * rss:backup:list, rss:backup:verify and rss:backup:restore on a scratch installation. They need the
 * s3 service of docker-compose.testing.yml and are skipped without it.
 */
final class BackupRestoreTest extends TestCase
{
    use InteractsWithBackupBucket;
    use ScratchInstallation;

    protected const string PASSPHRASE = 'restore test passphrase';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createScratchInstallation(self::PASSPHRASE);
        $this->useBackupBucket();
    }

    protected function tearDown(): void
    {
        $this->removeScratchInstallation();
        parent::tearDown();
    }

    protected function backup(): string
    {
        $this->artisan('rss:backup')->assertSuccessful();

        return BackupRun::query()->where('kind', BackupRun::BACKUP)->latest('id')->value('object_name');
    }

    /**
     * @return string[]
     */
    protected function probeValues(): array
    {
        return DB::table('backup_probe')->orderBy('id')->pluck('value')->all();
    }

    protected function preRestoreFolder(): string
    {
        $folders = glob($this->storage . '/pre-restore-*');
        $this->assertCount(1, $folders);

        return $folders[0];
    }

    public function test_list(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 8)->setTime(3, 30, 0));
        $this->backup();
        $this->travelTo(now()->setDate(2026, 11, 9)->setTime(3, 30, 0));
        $this->backup();
        Storage::disk('backups')->put('notes.txt', 'not a backup');

        $size = fn (string $name) => BackupListCommand::size(Storage::disk('backups')->size($name));

        $this->artisan('rss:backup:list')->assertSuccessful()->expectsTable(['Name', 'Size', 'Created'], [
            ['rss-backup-20261109-033000.tar.gz.enc', $size('rss-backup-20261109-033000.tar.gz.enc'), '2026-11-09 03:30:00 UTC'],
            ['rss-backup-20261108-033000.tar.gz.enc', $size('rss-backup-20261108-033000.tar.gz.enc'), '2026-11-08 03:30:00 UTC'],
        ]);
    }

    public function test_verify_the_latest_backup(): void
    {
        $name = $this->backup();

        $this->artisan('rss:backup:verify')->assertSuccessful()->expectsOutput("Backup {$name} is complete and readable.");

        $run = BackupRun::query()->where('kind', BackupRun::VERIFY)->sole();
        $this->assertEquals(BackupRun::SUCCEEDED, $run->status);
        $this->assertEquals($name, $run->object_name);
        $this->assertEquals([], File::directories($this->storage . '/verify-tmp'));
    }

    public function test_corrupted_object(): void
    {
        $name = $this->backup();
        $disk = Storage::disk('backups');
        $content = $disk->get($name);
        $content[strlen($content) - 40] = chr(ord($content[strlen($content) - 40]) ^ 0x01);
        $disk->put($name, $content);

        $this->artisan('rss:backup:verify', ['backup' => $name])->assertFailed();

        $run = BackupRun::query()->where('kind', BackupRun::VERIFY)->sole();
        $this->assertEquals(BackupRun::FAILED, $run->status);
        $this->assertStringContainsString('Checksum mismatch', $run->error);
        $this->assertEquals(['before'], $this->probeValues());
        $this->assertFileExists($this->storage . '/app/public/thumbs/a.jpg');
    }

    public function test_restore_latest(): void
    {
        $thumbnail = file_get_contents($this->storage . '/app/public/thumbs/a.jpg');
        $this->backup();
        // Changes after the backup, which the restore undoes
        DB::table('backup_probe')->insert(['value' => 'after']);
        unlink($this->storage . '/app/public/thumbs/a.jpg');
        file_put_contents($this->storage . '/app/public/thumbs/new.jpg', 'new');

        $this->artisan('rss:backup:restore', ['backup' => 'latest', '--force' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Restored rss-backup-');

        DB::purge('sqlite');
        $this->assertEquals(['before'], $this->probeValues());
        $this->assertEquals($thumbnail, file_get_contents($this->storage . '/app/public/thumbs/a.jpg'));
        $this->assertFileDoesNotExist($this->storage . '/app/public/thumbs/new.jpg');
        $this->assertFalse(app()->isDownForMaintenance());
        // The replaced data is kept, and the restore is recorded in the restored database
        $preRestore = $this->preRestoreFolder();
        $this->assertFileExists($preRestore . '/public/thumbs/new.jpg');
        $this->assertEquals(['before', 'after'], (new \PDO('sqlite:' . $preRestore . '/database.sqlite'))->query('SELECT value FROM backup_probe ORDER BY id')->fetchAll(\PDO::FETCH_COLUMN));
        $this->assertEquals(BackupRun::SUCCEEDED, BackupRun::query()->where('kind', BackupRun::RESTORE)->sole()->status);
        $this->assertEquals([], File::directories($this->storage . '/restore-tmp'));
        // The backup's own run was still running in its snapshot; after the restore it shows as succeeded
        $this->assertEquals(0, BackupRun::query()->where('status', BackupRun::RUNNING)->count());
        $backupRun = BackupRun::query()->where('kind', BackupRun::BACKUP)->sole();
        $this->assertEquals(BackupRun::SUCCEEDED, $backupRun->status);
        $this->assertStringStartsWith('rss-backup-', $backupRun->object_name);
    }

    public function test_older_schema(): void
    {
        $this->backup();
        // A migration that arrived after the backup was made
        File::ensureDirectoryExists($this->storage . '/later-migrations');
        file_put_contents($this->storage . '/later-migrations/2099_01_01_000000_create_restore_probe_table.php', <<<'PHP'
            <?php
            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\Schema;
            return new class () extends Migration {
                public function up(): void
                {
                    Schema::create('restore_probe', fn (Blueprint $table) => $table->id());
                }
            };
            PHP);
        $this->app['migrator']->path($this->storage . '/later-migrations');

        $this->artisan('rss:backup:restore', ['backup' => 'latest', '--force' => true])->assertSuccessful();

        DB::purge('sqlite');
        $this->assertTrue(Schema::hasTable('restore_probe'));
        $this->assertEquals(['before'], $this->probeValues());
    }

    public function test_failure_after_the_swap_puts_the_live_data_back(): void
    {
        $this->backup();
        DB::table('backup_probe')->insert(['value' => 'after']);
        file_put_contents($this->storage . '/app/public/thumbs/new.jpg', 'new');
        File::ensureDirectoryExists($this->storage . '/later-migrations');
        file_put_contents($this->storage . '/later-migrations/2099_01_01_000000_broken.php', <<<'PHP'
            <?php
            use Illuminate\Database\Migrations\Migration;
            return new class () extends Migration {
                public function up(): void
                {
                    throw new RuntimeException('Broken migration');
                }
            };
            PHP);
        $this->app['migrator']->path($this->storage . '/later-migrations');

        $this->artisan('rss:backup:restore', ['backup' => 'latest', '--force' => true])
            ->assertFailed()
            ->expectsOutputToContain('Broken migration');

        DB::purge('sqlite');
        $this->assertEquals(['before', 'after'], $this->probeValues());
        $this->assertFileExists($this->storage . '/app/public/thumbs/new.jpg');
        $this->assertEquals('base64:testkey', file_get_contents($this->storage . '/app.key'));
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertEquals(BackupRun::FAILED, BackupRun::query()->where('kind', BackupRun::RESTORE)->sole()->status);
    }

    public function test_wrong_passphrase(): void
    {
        $this->backup();
        DB::table('backup_probe')->insert(['value' => 'after']);
        config(['backups.passphrase' => 'a different passphrase']);

        $this->artisan('rss:backup:restore', ['backup' => 'latest', '--force' => true])
            ->assertFailed()
            ->expectsOutput('The backup could not be decrypted. Check BACKUP_PASSPHRASE.');

        $this->assertEquals(['before', 'after'], $this->probeValues());
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertEquals([], glob($this->storage . '/pre-restore-*'));
        $run = BackupRun::query()->where('kind', BackupRun::RESTORE)->sole();
        $this->assertEquals(BackupRun::FAILED, $run->status);
    }

    public function test_restored_key(): void
    {
        // The installation's generated key at backup time, and an AI key saved with it
        $oldKey = 'base64:' . base64_encode(random_bytes(32));
        file_put_contents($this->storage . '/app.key', $oldKey);
        $saved = (new Encrypter(base64_decode(substr($oldKey, 7)), 'AES-256-CBC'))->encryptString('sk-secret-123');
        DB::table('backup_probe')->insert(['value' => $saved]);
        $this->backup();
        // A new volume generated another key on its first start
        file_put_contents($this->storage . '/app.key', 'base64:' . base64_encode(random_bytes(32)));

        $this->artisan('rss:backup:restore', ['backup' => 'latest', '--force' => true])
            ->assertSuccessful()
            ->expectsOutput('The application key was restored. Restart the container so it is used.');

        $this->assertEquals($oldKey, file_get_contents($this->storage . '/app.key'));
        DB::purge('sqlite');
        // After the restart the restored key decrypts the saved AI key
        $restoredKey = file_get_contents($this->storage . '/app.key');
        $encrypter = new Encrypter(base64_decode(substr($restoredKey, 7)), 'AES-256-CBC');
        $this->assertEquals('sk-secret-123', $encrypter->decryptString(DB::table('backup_probe')->orderByDesc('id')->value('value')));
    }

    public function test_key_file_is_not_restored_when_app_key_is_set_by_the_operator(): void
    {
        $this->backup();
        // With APP_KEY in the environment the installation never writes a key file
        unlink($this->storage . '/app.key');

        $this->artisan('rss:backup:restore', ['backup' => 'latest', '--force' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('This installation sets APP_KEY, so the key file of the backup was not restored.');

        $this->assertFileDoesNotExist($this->storage . '/app.key');
        $this->assertEquals('base64:testkey', file_get_contents($this->preRestoreFolder() . '/app.key.from-backup'));
    }

    public function test_restore_asks_first(): void
    {
        $this->backup();
        DB::table('backup_probe')->insert(['value' => 'after']);

        $this->artisan('rss:backup:restore', ['backup' => 'latest'])
            ->expectsConfirmation(sprintf('Restore %s? This replaces the database and the stored images of this installation.', BackupRun::query()->value('object_name')), 'no')
            ->assertFailed();

        $this->assertEquals(['before', 'after'], $this->probeValues());
    }

    public function test_unknown_backup(): void
    {
        $this->artisan('rss:backup:restore', ['backup' => 'rss-backup-20200101-000000.tar.gz.enc', '--force' => true])
            ->assertFailed()
            ->expectsOutput('There is no backup named rss-backup-20200101-000000.tar.gz.enc.');
        $this->artisan('rss:backup:verify')->assertFailed()->expectsOutput('There are no backups yet.');
    }
}
