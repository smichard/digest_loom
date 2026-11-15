<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Jobs\SendDigestJob;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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
     * A verified user in the given account time zone with one digest, both saved at the given time (UTC).
     * @param array<string, mixed> $digest
     * @param array<string, mixed> $attributes
     */
    protected function subscriber(array $digest = [], string $savedAt = '2026-11-01 12:00', array $attributes = [], string $timezone = 'Europe/Berlin'): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), ...$attributes]);
        Carbon::setTestNow(Carbon::parse($savedAt, 'UTC'));
        (new AppSettings($user))->save(['timezone' => $timezone]);
        $this->addDigest($user, $digest);

        return $user;
    }

    /**
     * @param array<string, mixed> $digest
     */
    protected function addDigest(User $user, array $digest = []): Digest
    {
        return $user->digests()->create(array_merge([
            'name' => 'Digest',
            'frequency' => 'daily',
            'weekday' => 1,
            'hour' => 7,
            'tags' => [],
            'enabled' => true,
            'schedule_saved_at' => now(),
        ], $digest));
    }

    protected function runAt(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
        $this->artisan('rss:send-digests')->assertSuccessful();
    }

    /**
     * @return string[] The period starts of the user's deliveries, in UTC
     */
    protected function periods(User|Digest $owner): array
    {
        $deliveries = $owner instanceof User ? $owner->digestDeliveries() : $owner->deliveries();

        return $deliveries->orderBy('period_start')->get()->map(fn (DigestDelivery $delivery) => $delivery->period_start->utc()->format('Y-m-d H:i'))->all();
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
        $user->digests()->sole()->deliveries()->create(['user_id' => $user->id, 'period_start' => Carbon::parse('2026-11-09 06:00', 'UTC'), 'status' => DigestDelivery::PENDING]);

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
        $this->subscriber(['enabled' => false]);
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
        $user = $this->subscriber(['frequency' => 'weekly', 'weekday' => 1], '2026-11-11 10:00');

        $this->runAt('2026-11-11 10:15');
        $this->runAt('2026-11-16 05:45');
        $this->assertSame([], $this->periods($user));

        $this->runAt('2026-11-16 06:00');
        $this->assertSame(['2026-11-16 06:00'], $this->periods($user));
    }

    public function test_weekdays_digest_is_sent_monday_to_friday(): void
    {
        $user = $this->subscriber(['frequency' => 'weekdays'], '2026-11-01 12:00');

        // 2026-11-06 is a Friday, the 7th a Saturday, the 8th a Sunday and the 9th a Monday
        $this->runAt('2026-11-06 06:00');
        $this->runAt('2026-11-07 06:00');
        $this->runAt('2026-11-08 06:00');
        $this->runAt('2026-11-09 06:00');

        $this->assertSame(['2026-11-06 06:00', '2026-11-09 06:00'], $this->periods($user));
    }

    public function test_weekdays_saved_on_a_weekend_starts_on_monday(): void
    {
        // Saved on Saturday 2026-11-14, so Friday's digest is not sent late
        $user = $this->subscriber(['frequency' => 'weekdays'], '2026-11-14 10:00');

        $this->runAt('2026-11-14 10:15');
        $this->runAt('2026-11-15 12:00');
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
        $newYork = $this->subscriber(timezone: 'America/New_York');

        $this->runAt('2026-11-09 06:00');
        $this->assertSame(['2026-11-09 06:00'], $this->periods($berlin));
        $this->assertSame(['2026-11-08 12:00'], $this->periods($newYork));
    }

    public function test_two_digests_due_together_are_both_queued(): void
    {
        $user = $this->subscriber(['name' => 'Morning']);
        $this->addDigest($user, ['name' => 'Evening']);

        $this->runAt('2026-11-09 06:00');
        $this->runAt('2026-11-09 06:15');

        $this->assertSame(['2026-11-09 06:00', '2026-11-09 06:00'], $this->periods($user));
        $this->assertSame(2, $user->digestDeliveries()->distinct('digest_id')->count('digest_id'));
        Queue::assertPushed(SendDigestJob::class, 2);
    }

    public function test_each_digest_has_its_own_hour_and_frequency(): void
    {
        $user = $this->subscriber(['name' => 'Morning'], '2026-11-09 05:00');
        $evening = $this->addDigest($user, ['name' => 'Evening', 'hour' => 19]);
        // 2026-11-09 is a Monday; this one is due on Saturdays only
        $weekend = $this->addDigest($user, ['name' => 'Weekend', 'frequency' => 'weekly', 'weekday' => 6]);

        $this->runAt('2026-11-09 06:00');
        $this->assertSame(['2026-11-09 06:00'], $this->periods($user));
        $this->assertSame([], $this->periods($weekend));

        $this->runAt('2026-11-09 18:00');
        $this->assertSame(['2026-11-09 18:00'], $this->periods($evening));

        $this->runAt('2026-11-14 06:00');
        $this->assertSame(['2026-11-14 06:00'], $this->periods($weekend));
    }

    public function test_a_digest_that_is_off_is_skipped_while_the_others_are_queued(): void
    {
        $user = $this->subscriber(['name' => 'On']);
        $off = $this->addDigest($user, ['name' => 'Off', 'enabled' => false]);

        $this->runAt('2026-11-09 06:00');

        $this->assertSame(['2026-11-09 06:00'], $this->periods($user));
        $this->assertSame([], $this->periods($off));
    }

    public function test_changing_the_account_time_zone_never_sends_a_due_time_that_passed_in_the_old_zone(): void
    {
        $user = $this->subscriber();
        $this->runAt('2026-11-08 06:00');

        // At 06:30 UTC the account moves to New York, where 07:00 of the day before was due at 12:00 UTC
        Carbon::setTestNow(Carbon::parse('2026-11-09 06:30', 'UTC'));
        (new AppSettings($user))->save(['timezone' => 'America/New_York']);
        $this->runAt('2026-11-09 06:45');
        $this->assertSame(['2026-11-08 06:00'], $this->periods($user));

        $this->runAt('2026-11-09 12:00');
        $this->assertSame(['2026-11-08 06:00', '2026-11-09 12:00'], $this->periods($user));
    }

    public function test_the_spring_forward_gap_sends_once(): void
    {
        // 02:00 does not exist in Berlin on 2027-03-28: the digest moves forward to 03:00 CEST, 01:00 UTC
        $user = $this->subscriber(['hour' => 2], '2027-03-20 12:00');
        $this->runAt('2027-03-27 01:00');

        foreach (['2027-03-28 00:00', '2027-03-28 01:00', '2027-03-28 01:15', '2027-03-28 02:00'] as $time) {
            $this->runAt($time);
        }

        $this->assertSame(['2027-03-27 01:00', '2027-03-28 01:00'], $this->periods($user));
    }

    public function test_the_fall_back_repeated_hour_sends_once_at_its_first_occurrence(): void
    {
        // 02:00 happens twice in Berlin on 2026-10-25: 00:00 UTC (CEST) and 01:00 UTC (CET)
        $user = $this->subscriber(['hour' => 2], '2026-10-20 12:00');

        foreach (['2026-10-25 00:00', '2026-10-25 00:15', '2026-10-25 01:00', '2026-10-25 01:15', '2026-10-25 02:00'] as $time) {
            $this->runAt($time);
        }

        $this->assertSame(['2026-10-25 00:00'], $this->periods($user));
    }

    public function test_an_unverified_user_with_enabled_digests_sends_nothing(): void
    {
        $user = $this->subscriber(attributes: ['email_verified_at' => null]);
        $this->addDigest($user, ['name' => 'Second']);

        $this->runAt('2026-11-09 06:00');

        $this->assertSame(0, DigestDelivery::query()->count());
    }

    public function test_a_digest_the_migration_moved_does_not_send_its_sent_period_again(): void
    {
        // Sent at 07:00 Berlin (06:00 UTC) before the update; the update moved the delivery to the digest at 07:05
        $user = User::factory()->create(['email_verified_at' => now()]);
        $legacy = ['digest_enabled' => '1', 'digest_hour' => '7', 'digest_timezone' => 'Europe/Berlin'];
        foreach ($legacy as $key => $value) {
            DB::table('settings')->insert(['user_id' => $user->id, 'key' => $key, 'value' => $value, 'created_at' => '2026-11-01 12:00:00', 'updated_at' => '2026-11-01 12:00:00']);
        }
        DigestDelivery::query()->create(['user_id' => $user->id, 'period_start' => '2026-11-09 06:00:00', 'status' => DigestDelivery::SENT]);

        (require database_path('migrations/2026_11_16_000002_move_digest_settings_into_digests.php'))->up();
        $this->runAt('2026-11-09 06:05');
        $this->runAt('2026-11-09 06:20');

        $this->assertSame(['2026-11-09 06:00'], $this->periods($user));
        $this->assertSame(DigestDelivery::SENT, $user->digestDeliveries()->sole()->status);
        Queue::assertNothingPushed();

        $this->runAt('2026-11-10 06:00');
        $this->assertSame(['2026-11-09 06:00', '2026-11-10 06:00'], $this->periods($user));
    }

    public function test_scheduled_every_fifteen_minutes(): void
    {
        Artisan::call('schedule:list');

        $this->assertMatchesRegularExpression('#\*/15 \* \* \* \*\s+php artisan rss:send-digests#', Artisan::output());
    }
}
