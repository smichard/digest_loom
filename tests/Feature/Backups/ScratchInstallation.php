<?php

namespace Tests\Feature\Backups;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * A scratch installation for backup and restore tests: its own storage folder with stored images, a key
 * file, a session and a log, and a migrated SQLite file database, so backups see a real file layout.
 */
trait ScratchInstallation
{
    protected string $storage;

    protected function createScratchInstallation(string $passphrase): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Built-in backups need SQLite.');
        }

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

        config(['backups.passphrase' => $passphrase, 'backups.keep' => ['daily' => 7, 'weekly' => 8, 'monthly' => 6]]);
    }

    protected function removeScratchInstallation(): void
    {
        if (! isset($this->storage)) {
            return;
        }

        DB::purge('sqlite');
        File::deleteDirectory($this->storage);
    }
}
