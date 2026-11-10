<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Jobs\SendDigestJob;
use App\Models\DigestDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class SendDigestsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['digest.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://digest.example']);
        Queue::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * A verified user whose digest settings were saved at the given time (UTC).
     */
    protected function subscriber(array $settings = [], string $savedAt = '2026-11-01 12:00', array $attributes = []): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), ...$attributes]);
        Carbon::setTestNow(Carbon::parse($savedAt, 'UTC'));
        (new AppSettings($user))->save(array_merge([
            'digest_enabled' => '1',
            'digest_frequency' => 'daily',
            'digest_weekday' => '1',
            'digest_hour' => '7',
            'digest_timezone' => 'Europe/Berlin',
        ], $settings));

        return $user;
    }

    protected function runAt(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
        $this->artisan('rss:send-digests')->assertSuccessful();
    }

    /**
     * @return string[] The period starts of the user's deliveries, in UTC
     */
    protected function periods(User $user): array
    {
        return $user->digestDeliveries()->orderBy('period_start')->get()->map(fn (DigestDelivery $delivery) => $delivery->period_start->utc()->format('Y-m-d H:i'))->all();
    }

    public function test_due_digest_is_queued_once_per_period(): void
    {
        $user = $this->subscriber();

        $this->runAt('2026-11-09 06:00');
        $this->runAt('2026-11-09 06:15');

        $this->assertSame(['2026-11-09 06:00'], $this->periods($user));
        $delivery = $user->digestDeliveries()->sole();
        $this->assertSame(DigestDelivery::PENDING, $delivery->status);
        Queue::assertPushed(SendDigestJob::class, 1);
        Queue::assertPushed(SendDigestJob::class, fn (SendDigestJob $job) => $job->deliveryId === $delivery->id);
    }

    public function test_next_day_is_a_new_period(): void
    {
        $user = $this->subscriber();

        $this->runAt('2026-11-09 06:00');
        $this->runAt('2026-11-10 06:00');

        $this->assertSame(['2026-11-09 06:00', '2026-11-10 06:00'], $this->periods($user));
        Queue::assertPushed(SendDigestJob::class, 2);
    }

    public function test_period_queued_by_another_run_is_skipped(): void
    {
        $user = $this->subscriber();
        $user->digestDeliveries()->create(['period_start' => Carbon::parse('2026-11-09 06:00', 'UTC'), 'status' => DigestDelivery::PENDING]);

        $this->runAt('2026-11-09 06:15');

        $this->assertSame(['2026-11-09 06:00'], $this->periods($user));
        Queue::assertNothingPushed();
    }

    public function test_unverified_email_is_skipped(): void
    {
        $this->subscriber(attributes: ['email_verified_at' => null]);
        $this->subscriber(attributes: ['email' => null]);

        $this->runAt('2026-11-09 06:00');

        $this->assertSame(0, DigestDelivery::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_suspended_account_is_skipped(): void
    {
        $this->subscriber(attributes: ['suspended_at' => now()]);

        $this->runAt('2026-11-09 06:00');

        $this->assertSame(0, DigestDelivery::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_digest_turned_off_is_skipped(): void
    {
        $this->subscriber(['digest_enabled' => '0']);
        User::factory()->create(['email_verified_at' => now()]);

        $this->runAt('2026-11-09 06:00');

        $this->assertSame(0, DigestDelivery::query()->count());
    }

    public function test_installation_without_digests_sends_nothing(): void
    {
        $this->subscriber();
        config(['digest.enabled' => false]);

        $this->runAt('2026-11-09 06:00');
        config(['digest.enabled' => true, 'mail.configured' => false]);
        $this->runAt('2026-11-09 06:15');

        $this->assertSame(0, DigestDelivery::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_weekly_on_monday_saved_midweek_starts_next_monday(): void
    {
        // Saved on Wednesday 2026-11-11, so last Monday's digest is not sent late
        $user = $this->subscriber(['digest_frequency' => 'weekly', 'digest_weekday' => '1'], '2026-11-11 10:00');

        $this->runAt('2026-11-11 10:15');
        $this->runAt('2026-11-16 05:45');
        $this->assertSame([], $this->periods($user));

        $this->runAt('2026-11-16 06:00');
        $this->assertSame(['2026-11-16 06:00'], $this->periods($user));
    }

    public function test_turned_on_after_todays_hour_starts_tomorrow(): void
    {
        $user = $this->subscriber(savedAt: '2026-11-09 09:00');

        $this->runAt('2026-11-09 09:00');
        $this->assertSame([], $this->periods($user));

        $this->runAt('2026-11-10 06:00');
        $this->assertSame(['2026-11-10 06:00'], $this->periods($user));
    }

    public function test_only_the_latest_period_is_sent_after_downtime(): void
    {
        $user = $this->subscriber();
        $this->runAt('2026-11-07 06:00');

        // Down for two days: the missed 2026-11-08 digest is not sent late
        $this->runAt('2026-11-09 12:00');

        $this->assertSame(['2026-11-07 06:00', '2026-11-09 06:00'], $this->periods($user));
    }

    public function test_daylight_saving_keeps_the_local_hour(): void
    {
        $user = $this->subscriber(savedAt: '2027-03-20 12:00');

        $this->runAt('2027-03-27 06:00');
        // The night to 2027-03-28 switches to summer time: 07:00 Berlin is now 05:00 UTC
        $this->runAt('2027-03-28 05:00');
        $this->runAt('2027-03-28 06:00');

        $this->assertSame(['2027-03-27 06:00', '2027-03-28 05:00'], $this->periods($user));
    }

    public function test_each_user_in_their_time_zone(): void
    {
        $berlin = $this->subscriber();
        $newYork = $this->subscriber(['digest_timezone' => 'America/New_York']);

        $this->runAt('2026-11-09 06:00');
        $this->assertSame(['2026-11-09 06:00'], $this->periods($berlin));
        $this->assertSame(['2026-11-08 12:00'], $this->periods($newYork));
    }

    public function test_scheduled_every_fifteen_minutes(): void
    {
        Artisan::call('schedule:list');

        $this->assertMatchesRegularExpression('#\*/15 \* \* \* \*\s+php artisan rss:send-digests#', Artisan::output());
    }
}
