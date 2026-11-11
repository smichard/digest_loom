<?php

namespace Tests\Feature\Monitoring;

use App\Mail\ConfirmEmailChange;
use App\Models\BackupRun;
use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use App\Monitoring\Health\Checks\DiskCheck;
use App\Monitoring\Health\Checks\FeedUpdatesCheck;
use App\Monitoring\Health\Checks\SchedulerCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class HealthEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected const string TOKEN = 'health-test-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['health.token' => self::TOKEN]);
        SchedulerCheck::mark();
        FeedUpdatesCheck::mark();
    }

    protected function health(): TestResponse
    {
        return $this->getJson('/health', ['Authorization' => 'Bearer ' . self::TOKEN]);
    }

    protected function failJob(string $displayName, int $hoursAgo): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => $displayName, 'data' => ['command' => 'encrypted']]),
            'exception' => 'RuntimeException: Connection to mail.example.com refused for alice@example.com',
            'failed_at' => now()->subHours($hoursAgo),
        ]);
    }

    protected function queueJob(int $minutesWaiting): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes($minutesWaiting)->getTimestamp(),
            'created_at' => now()->subMinutes($minutesWaiting)->getTimestamp(),
        ]);
    }

    protected function useDiskWithFreePercent(float $percent): void
    {
        $this->app->bind(DiskCheck::class, fn () => new class ($percent) extends DiskCheck {
            public function __construct(protected float $percent)
            {
            }

            protected function totalSpace(): ?float
            {
                return 1000.0;
            }

            protected function freeSpace(): ?float
            {
                return $this->percent * 10;
            }
        });
    }

    public function test_valid_token_gets_the_report(): void
    {
        $this->useDiskWithFreePercent(50);

        $response = $this->health()->assertOk()->assertJsonPath('status', 'ok');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(
            ['database', 'disk', 'queue', 'failed_jobs', 'scheduler', 'feed_updates', 'feed_errors', 'mail'],
            array_keys($response->json('checks')),
        );
        $response->assertJsonStructure(['checks' => ['database' => ['status', 'message', 'value']]]);
    }

    public function test_token_as_query_parameter(): void
    {
        $this->getJson('/health?token=' . self::TOKEN)->assertOk();
    }

    public function test_wrong_or_missing_token_is_404(): void
    {
        $this->getJson('/health', ['Authorization' => 'Bearer wrong'])->assertNotFound();
        $this->getJson('/health?token=wrong')->assertNotFound();
        $this->getJson('/health')->assertNotFound();
    }

    public function test_404_without_a_configured_token(): void
    {
        config(['health.token' => null]);

        $this->getJson('/health')->assertNotFound();
        $this->getJson('/health?token=')->assertNotFound();
    }

    public function test_no_session_is_needed_or_started(): void
    {
        $response = $this->get('/health?token=' . self::TOKEN)->assertOk();

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_up_is_unchanged(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_the_report_is_cached_for_30_seconds(): void
    {
        $this->health()->assertJsonPath('checks.failed_jobs.value', 0);
        $this->failJob('App\\Jobs\\RefreshFeedJob', 1);

        $this->health()->assertJsonPath('checks.failed_jobs.value', 0);
        $this->travel(31)->seconds();
        $this->health()->assertJsonPath('checks.failed_jobs.value', 1);
    }

    public function test_disk_nearly_full(): void
    {
        $this->useDiskWithFreePercent(1);
        $this->health()->assertStatus(503)->assertJsonPath('checks.disk.status', 'failing')->assertJsonPath('checks.disk.value', 1);
    }

    public function test_disk_below_the_threshold_is_degraded(): void
    {
        $this->useDiskWithFreePercent(5);
        $this->health()->assertOk()->assertJsonPath('status', 'degraded')->assertJsonPath('checks.disk.status', 'degraded');
    }

    public function test_database_not_writable(): void
    {
        Schema::drop('cache');

        $this->health()->assertStatus(503)->assertJsonPath('checks.database.status', 'failing');
    }

    public function test_queue_backlog(): void
    {
        $this->queueJob(20);
        $this->health()->assertJsonPath('checks.queue.status', 'degraded')->assertJsonPath('checks.queue.value', 20);

        $this->travel(31)->seconds();
        $this->queueJob(50);
        $this->health()->assertStatus(503)->assertJsonPath('checks.queue.status', 'failing');
    }

    public function test_delayed_jobs_do_not_count(): void
    {
        $this->queueJob(-30);
        $this->health()->assertJsonPath('checks.queue.status', 'ok');
    }

    public function test_failed_job(): void
    {
        $this->failJob('App\\Jobs\\RefreshFeedJob', 2);
        $this->failJob('App\\Jobs\\RefreshFeedJob', 30);

        $this->health()->assertOk()
            ->assertJsonPath('checks.failed_jobs.status', 'degraded')
            ->assertJsonPath('checks.failed_jobs.value', 1);
    }

    public function test_scheduler_not_running(): void
    {
        $this->travel(10)->minutes();
        FeedUpdatesCheck::mark();

        $response = $this->health()->assertStatus(503)->assertJsonPath('status', 'failing')->assertJsonPath('checks.scheduler.status', 'failing');
        $this->assertSame('Last ran 10 minutes ago', $response->json('checks.scheduler.message'));
    }

    public function test_stalled_feed_updates(): void
    {
        $this->travel(40)->minutes();
        SchedulerCheck::mark();

        $this->health()->assertStatus(503)->assertJsonPath('checks.feed_updates.status', 'failing');
    }

    public function test_most_followed_feeds_failing_is_degraded(): void
    {
        UserFeed::factory()->count(2)->create(['feed_id' => fn () => Feed::factory()->create(['last_fetch_error' => 'Timed out'])]);
        UserFeed::factory()->create();
        // Not followed, so not counted
        Feed::factory()->create();

        $this->health()->assertJsonPath('checks.feed_errors.status', 'degraded')->assertJsonPath('checks.feed_errors.message', '2 of 3 followed feeds failed their last fetch');
    }

    public function test_mail_failures(): void
    {
        $this->failJob(ConfirmEmailChange::class, 1);
        $this->failJob(ConfirmEmailChange::class, 2);
        $this->failJob('App\\Jobs\\SendDigestJob', 3);
        $this->failJob('App\\Jobs\\RefreshFeedJob', 3);

        $this->health()->assertJsonPath('checks.mail.status', 'degraded')
            ->assertJsonPath('checks.mail.value', 3)
            ->assertJsonPath('checks.mail.message', '3 failed in the last 24 hours: ConfirmEmailChange (2), SendDigestJob (1)');
    }

    protected function configureBackups(): void
    {
        $this->skipUnlessBackupsSupported();
        config(['backups.s3.bucket' => 'b', 'backups.s3.key' => 'k', 'backups.s3.secret' => 's', 'backups.passphrase' => 'p']);
    }

    protected function backupRun(string $kind, string $status, int $hoursAgo): void
    {
        BackupRun::query()->create(['kind' => $kind, 'status' => $status, 'started_at' => now()->subHours($hoursAgo + 1), 'finished_at' => now()->subHours($hoursAgo)]);
    }

    public function test_backups_not_configured(): void
    {
        $checks = $this->health()->json('checks');

        $this->assertArrayNotHasKey('backup', $checks);
        $this->assertArrayNotHasKey('backup_verification', $checks);
    }

    public function test_missed_backup(): void
    {
        $this->configureBackups();
        $this->backupRun(BackupRun::BACKUP, BackupRun::SUCCEEDED, 30);
        $this->backupRun(BackupRun::BACKUP, BackupRun::FAILED, 6);

        $this->health()->assertStatus(503)->assertJsonPath('checks.backup.status', 'failing');
    }

    public function test_no_backup_yet(): void
    {
        $this->configureBackups();
        $this->health()->assertJsonPath('checks.backup.status', 'failing')->assertJsonPath('checks.backup_verification.status', 'ok');
    }

    public function test_recent_backup_and_verification(): void
    {
        $this->configureBackups();
        $this->backupRun(BackupRun::BACKUP, BackupRun::SUCCEEDED, 3);
        $this->backupRun(BackupRun::VERIFY, BackupRun::SUCCEEDED, 2);

        $this->health()->assertJsonPath('checks.backup.status', 'ok')->assertJsonPath('checks.backup_verification.status', 'ok');
    }

    public function test_failed_or_old_verification_is_degraded(): void
    {
        $this->configureBackups();
        $this->backupRun(BackupRun::BACKUP, BackupRun::SUCCEEDED, 3);
        $this->backupRun(BackupRun::VERIFY, BackupRun::FAILED, 2);
        $this->health()->assertJsonPath('checks.backup_verification.status', 'degraded');

        BackupRun::query()->where('kind', BackupRun::VERIFY)->delete();
        $this->backupRun(BackupRun::VERIFY, BackupRun::SUCCEEDED, 9 * 24);
        $this->travel(31)->seconds();
        $this->health()->assertJsonPath('checks.backup_verification.status', 'degraded');
    }

    public function test_the_report_contains_no_personal_data(): void
    {
        $this->configureBackups();
        config(['health.heartbeat_url' => 'https://hc-ping.example.com/secret-uuid']);
        $user = User::factory()->create(['name' => 'Alice Example', 'email' => 'alice@example.com']);
        UserFeed::factory()->create(['user_id' => $user->id, 'name' => 'Alice Private Feed', 'feed_id' => Feed::factory()->create(['url' => 'https://private.example.com/feed.xml', 'last_fetch_error' => 'Timed out'])]);
        $this->failJob(ConfirmEmailChange::class, 1);
        $this->backupRun(BackupRun::BACKUP, BackupRun::FAILED, 1);
        BackupRun::query()->update(['object_name' => 'rss-backup-object', 'error' => 'Bucket secret-bucket denied']);

        $json = $this->health()->getContent();

        foreach (['Alice', 'alice@example.com', 'Private', 'private.example.com', $user->feed_token, self::TOKEN, 'hc-ping', 'mail.example.com', 'rss-backup-object', 'secret-bucket'] as $private) {
            $this->assertStringNotContainsString((string) $private, (string) $json);
        }
    }
}
