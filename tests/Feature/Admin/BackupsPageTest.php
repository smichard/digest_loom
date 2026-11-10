<?php

namespace Tests\Feature\Admin;

use App\Backups\BackupCreator;
use App\Http\Controllers\AdminBackupController;
use App\Models\AdminAuditEntry;
use App\Models\BackupRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class BackupsPageTest extends TestCase
{
    use RefreshDatabase;

    protected const array BACKUP_ENV = [
        'BACKUP_S3_BUCKET' => 'rss-backups',
        'BACKUP_S3_KEY' => 'access-key',
        'BACKUP_S3_SECRET' => 'secret-key',
        'BACKUP_PASSPHRASE' => 'a long passphrase',
    ];

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rss_auth.admin_emails' => 'ops@example.com']);
        $this->admin = User::factory()->email()->create(['name' => 'ops', 'email' => 'ops@example.com', 'auth_subject' => 'ops@example.com']);
        $this->actingAs($this->admin);
    }

    protected function configure(): void
    {
        $this->skipUnlessBackupsSupported();
        config([
            'backups.s3.bucket' => 'rss-backups',
            'backups.s3.key' => 'access-key',
            'backups.s3.secret' => 'secret-key',
            'backups.passphrase' => 'a long passphrase',
        ]);
    }

    protected function backupRun(string $status, string $started, string $kind = BackupRun::BACKUP): BackupRun
    {
        return BackupRun::query()->create(['kind' => $kind, 'status' => $status, 'started_at' => $started, 'finished_at' => $status === BackupRun::RUNNING ? null : $started]);
    }

    public function test_configured(): void
    {
        $this->configure();
        $this->backupRun(BackupRun::SUCCEEDED, '2026-11-08 03:30:00');
        $this->backupRun(BackupRun::FAILED, '2026-11-09 03:30:00', BackupRun::VERIFY)->update(['error' => 'Checksum mismatch']);
        Storage::fake('backups');
        Storage::disk('backups')->put('rss-backup-20261108-033000.tar.gz.enc', str_repeat('x', 10));
        Storage::disk('backups')->put('rss-backup-20261109-033000.tar.gz.enc', str_repeat('x', 20));
        Storage::disk('backups')->put('unrelated.txt', 'x');

        $this->get('/admin')->assertInertia(fn (Assert $page) => $page->where('backups', true));
        $this->get('/admin/backups')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin')
            ->where('tab', 'backups')
            ->has('backupState.runs', 2)
            ->where('backupState.runs.0.kind', 'verify')
            ->where('backupState.runs.0.error', 'Checksum mismatch')
            ->where('backupState.runs.1.status', 'succeeded')
            ->where('backupState.requested', false)
            ->where('backupState.running', false));
        $this->getJson('/admin/backups/stored')->assertOk()->assertExactJson([
            'backups' => [
                ['name' => 'rss-backup-20261109-033000.tar.gz.enc', 'size' => 20, 'created_at' => '2026-11-09T03:30:00+00:00'],
                ['name' => 'rss-backup-20261108-033000.tar.gz.enc', 'size' => 10, 'created_at' => '2026-11-08T03:30:00+00:00'],
            ],
            'error' => null,
        ]);
    }

    public function test_newest_50_runs(): void
    {
        $this->configure();
        for ($i = 0; $i < 55; $i++) {
            $this->backupRun(BackupRun::SUCCEEDED, now()->subDays(60 - $i)->toDateTimeString());
        }

        $this->get('/admin/backups')->assertInertia(fn (Assert $page) => $page->has('backupState.runs', 50));
    }

    public function test_no_secrets(): void
    {
        $this->configure();

        $content = (string) $this->get('/admin/backups')->getContent();

        $this->assertStringNotContainsString('a long passphrase', $content);
        $this->assertStringNotContainsString('secret-key', $content);
        $this->assertStringNotContainsString('access-key', $content);
    }

    public function test_not_configured(): void
    {
        config(['backups.passphrase' => null]);

        $this->get('/admin')->assertInertia(fn (Assert $page) => $page->where('backups', false));
        $this->get('/admin/backups')->assertNotFound();
        $this->getJson('/admin/backups/stored')->assertNotFound();
        $this->postJson('/admin/backups')->assertNotFound();
        $this->assertFalse(Cache::has(AdminBackupController::REQUESTED));
    }

    public function test_regular_user_gets_404(): void
    {
        $this->configure();
        $this->actingAs(User::factory()->email()->create());

        $this->get('/admin/backups')->assertNotFound();
        $this->getJson('/admin/backups/stored')->assertNotFound();
        $this->postJson('/admin/backups')->assertNotFound();
        $this->assertFalse(Cache::has(AdminBackupController::REQUESTED));
    }

    public function test_storage_unreachable(): void
    {
        $this->configure();
        $this->backupRun(BackupRun::SUCCEEDED, '2026-11-08 03:30:00');
        config(['filesystems.disks.backups' => [...config('filesystems.disks.backups'), 'endpoint' => 'http://127.0.0.1:1', 'use_path_style_endpoint' => true, 'bucket' => 'rss-backups', 'key' => 'k', 'secret' => 's']]);
        Storage::forgetDisk('backups');

        $response = $this->getJson('/admin/backups/stored')->assertOk()->assertJsonPath('backups', null);
        $this->assertStringStartsWith("The backup storage can't be read:", (string) $response->json('error'));
        $this->get('/admin/backups')->assertInertia(fn (Assert $page) => $page->has('backupState.runs', 1));
    }

    public function test_request_and_audit(): void
    {
        $this->configure();

        $this->postJson('/admin/backups', [], ['REMOTE_ADDR' => '203.0.113.7'])->assertOk()->assertJsonPath('backupState.requested', true);

        $this->assertTrue(Cache::has(AdminBackupController::REQUESTED));
        $entry = AdminAuditEntry::query()->sole();
        $this->assertSame('backup_requested', $entry->action);
        $this->assertSame('ops@example.com', $entry->admin_email);
        $this->assertNull($entry->target_user_id);
        $this->assertNull($entry->target_name);
        $this->assertNull($entry->target_email);
        $this->assertSame('203.0.113.7', $entry->ip);
    }

    public function test_already_requested(): void
    {
        $this->configure();
        $this->postJson('/admin/backups')->assertOk();

        $this->postJson('/admin/backups')->assertUnprocessable()->assertJsonPath('errors.backup.0', AdminBackupController::BUSY);

        $this->assertSame(1, AdminAuditEntry::query()->count());
    }

    public function test_already_running(): void
    {
        $this->configure();
        $run = $this->backupRun(BackupRun::RUNNING, now()->toDateTimeString());
        $this->get('/admin/backups')->assertInertia(fn (Assert $page) => $page->where('backupState.running', true));

        $this->postJson('/admin/backups')->assertUnprocessable()->assertJsonPath('errors.backup.0', AdminBackupController::BUSY);

        $run->succeed('rss-backup-20261110-070000.tar.gz.enc', 10);
        $lock = Cache::lock(BackupCreator::LOCK, 60);
        $lock->get();
        $this->postJson('/admin/backups')->assertUnprocessable();
        $lock->release();

        $this->assertFalse(Cache::has(AdminBackupController::REQUESTED));
        $this->assertSame(0, AdminAuditEntry::query()->count());
        $this->postJson('/admin/backups')->assertOk();
    }

    /**
     * @param array<string, string> $env
     */
    protected function scheduleList(array $env): string
    {
        $process = new Process([PHP_BINARY, base_path('artisan'), 'schedule:list'], base_path(), $env);
        $process->mustRun();

        return $process->getOutput();
    }

    public function test_the_scheduler_entry_exists_only_when_backups_are_configured(): void
    {
        $this->skipUnlessBackupsSupported();
        $empty = array_fill_keys(array_keys(self::BACKUP_ENV), '');

        $everyMinute = '/^\s*\*\s+\* \* \* \*\s+php artisan rss:backup\b/m';

        $this->assertDoesNotMatchRegularExpression($everyMinute, $this->scheduleList($empty));
        $this->assertDoesNotMatchRegularExpression($everyMinute, $this->scheduleList([...self::BACKUP_ENV, 'BACKUP_PASSPHRASE' => '']));
        $this->assertMatchesRegularExpression($everyMinute, $this->scheduleList(self::BACKUP_ENV));
        $this->assertDoesNotMatchRegularExpression('/rss:backup/', $this->scheduleList([...self::BACKUP_ENV, 'DB_CONNECTION' => 'pgsql']));
    }

    public function test_no_backups_tab_on_postgresql(): void
    {
        $this->configure();
        // Backups read the driver from the configuration; the test's open connection keeps working
        config(['database.connections.' . config('database.default') . '.driver' => 'pgsql']);

        $this->get('/admin')->assertInertia(fn (Assert $page) => $page->where('backups', false));
        $this->postJson('/admin/backups')->assertNotFound();
    }
}
