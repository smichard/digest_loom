<?php

namespace Tests\Feature\Billing;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class WebhookTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        Carbon::setTestNow('2026-11-15 12:00:00');
        $this->user = User::factory()->create(['email_verified_at' => now()]);
    }

    protected function plan(): string
    {
        return Entitlements::for($this->user)->name;
    }

    public function test_created_event_makes_the_account_pro(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();

        $subscription = Subscription::query()->sole();
        $this->assertSame($this->user->id, $subscription->user_id);
        $this->assertSame('sub_01hv8x29kz0t586xy6zn1a62ny', $subscription->paddle_subscription_id);
        $this->assertSame('active', $subscription->status);
        $this->assertSame('pri_01pro_monthly', $subscription->price_id);
        $this->assertSame('2026-12-11 09:59:57', $subscription->current_period_ends_at?->format('Y-m-d H:i:s'));
        $this->assertNull($subscription->scheduled_cancel_at);
        $this->assertSame('ctm_01hv6y1jedq4p1n0yqn5ba3ky4', $this->user->fresh()?->paddle_customer_id);
        $this->assertSame(Plan::PRO, $this->plan());
        $this->assertSame(['event_id' => 'evt_01hv8x2a7ftc4x9c3e7f1qm5ce', 'event_type' => 'subscription.created'], (array) DB::table('paddle_events')->select('event_id', 'event_type')->sole());
    }

    public function test_updated_price_makes_the_account_premium(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_updated_premium', $this->user))->assertOk();

        $this->assertSame('pri_01premium_monthly', Subscription::query()->sole()->price_id);
        $this->assertSame(Plan::PREMIUM, $this->plan());
    }

    public function test_forged_webhook(): void
    {
        $event = $this->paddleEvent('subscription_created_pro', $this->user);

        $this->postWebhook($event, secret: null)->assertUnauthorized();
        $this->postWebhook($event, secret: 'wrong secret')->assertUnauthorized();
        // A valid signature over another body
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}:{}", self::WEBHOOK_SECRET);
        $this->call('POST', '/billing/paddle/webhook', [], [], [], ['HTTP_PADDLE_SIGNATURE' => "ts={$timestamp};h1={$signature}", 'CONTENT_TYPE' => 'application/json'], (string) json_encode($event))
            ->assertUnauthorized();

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, DB::table('paddle_events')->count());
    }

    public function test_expired_timestamp_is_refused(): void
    {
        $event = $this->paddleEvent('subscription_created_pro', $this->user);

        $this->postWebhook($event, timestamp: time() - 301)->assertUnauthorized();
        $this->postWebhook($event, timestamp: time() + 301)->assertUnauthorized();
        $this->postWebhook($event, timestamp: time() - 299)->assertOk();
    }

    public function test_rotated_secret_accepts_any_h1(): void
    {
        $body = (string) json_encode($this->paddleEvent('subscription_created_pro', $this->user));
        $timestamp = time();
        $old = hash_hmac('sha256', "{$timestamp}:{$body}", 'the old secret');
        $new = hash_hmac('sha256', "{$timestamp}:{$body}", self::WEBHOOK_SECRET);

        $this->call('POST', '/billing/paddle/webhook', [], [], [], ['HTTP_PADDLE_SIGNATURE' => "ts={$timestamp};h1={$old};h1={$new}", 'CONTENT_TYPE' => 'application/json'], $body)
            ->assertOk();
        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_duplicate_delivery(): void
    {
        $event = $this->paddleEvent('subscription_created_pro', $this->user);
        $this->postWebhook($event)->assertOk();
        // The account changed meanwhile: a redelivery must not reapply the event
        Subscription::query()->update(['status' => 'paused']);

        $this->postWebhook($event)->assertOk();

        $this->assertSame('paused', Subscription::query()->sole()->status);
        $this->assertSame(1, DB::table('paddle_events')->count());
    }

    public function test_out_of_order(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_canceled', $this->user))->assertOk();

        // Occurred on 2026-11-20, before the cancellation on 2026-12-11, and arrives late
        $this->postWebhook($this->paddleEvent('subscription_updated_premium', $this->user))->assertOk();

        $this->assertSame('canceled', Subscription::query()->sole()->status);
        $this->assertSame(Plan::FREE, $this->plan());
    }

    public function test_events_of_the_same_second_keep_their_order(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $later = $this->paddleEvent('subscription_paused', $this->user);
        $later['occurred_at'] = '2026-11-11T10:00:00.900000Z';
        $earlier = $this->paddleEvent('subscription_updated_premium', $this->user);
        $earlier['occurred_at'] = '2026-11-11T10:00:00.500000Z';

        $this->postWebhook($later)->assertOk();
        $this->postWebhook($earlier)->assertOk();

        $this->assertSame('paused', Subscription::query()->sole()->status);
    }

    public function test_payment_failed(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_past_due', $this->user))->assertOk();

        $this->assertSame('past_due', Subscription::query()->sole()->status);
        $this->assertSame(Plan::PRO, $this->plan());
    }

    public function test_cancel_at_period_end_keeps_the_plan_until_then(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_updated_scheduled_cancel', $this->user))->assertOk();

        $this->assertSame('2026-12-11', Subscription::query()->sole()->scheduled_cancel_at?->format('Y-m-d'));
        $this->assertSame(Plan::PRO, $this->plan());

        // Past the end, even before the canceled webhook arrives
        Carbon::setTestNow('2026-12-11 10:00:00');
        app(Entitlements::class)->forget($this->user->id);
        $this->assertSame(Plan::FREE, $this->plan());
    }

    public function test_ended(): void
    {
        $this->user->starredPosts()->create(['url' => 'https://example.com/a', 'title' => 'A', 'description' => '', 'published_at' => 1, 'thumbnail' => '', 'source' => '', 'feed' => [], 'feeds' => [], 'starred_at' => time()]);
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_canceled', $this->user))->assertOk();

        $this->assertSame(Plan::FREE, $this->plan());
        $this->assertNull(Subscription::query()->sole()->current_period_ends_at);
        $this->assertSame(1, $this->user->starredPosts()->count());
    }

    public function test_paused_gives_free(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_paused', $this->user))->assertOk();

        $this->assertSame(Plan::FREE, $this->plan());
    }

    public function test_account_found_by_customer_id_without_custom_data(): void
    {
        $this->user->forceFill(['paddle_customer_id' => 'ctm_01hv6y1jedq4p1n0yqn5ba3ky4'])->save();

        $this->postWebhook($this->paddleEvent('subscription_created_pro', data: ['custom_data' => null]))->assertOk();

        $this->assertSame($this->user->id, Subscription::query()->sole()->user_id);
    }

    public function test_shared_customer_id_without_custom_data_is_not_guessed(): void
    {
        $this->user->forceFill(['paddle_customer_id' => 'ctm_01hv6y1jedq4p1n0yqn5ba3ky4'])->save();
        User::factory()->create(['paddle_customer_id' => 'ctm_01hv6y1jedq4p1n0yqn5ba3ky4']);

        $this->postWebhook($this->paddleEvent('subscription_created_pro', data: ['custom_data' => null]))->assertOk();

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_unknown_account_is_acknowledged(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_canceled', data: ['custom_data' => ['user_id' => '999'], 'customer_id' => 'ctm_unknown']))->assertOk();

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(1, DB::table('paddle_events')->count());
    }

    public function test_other_event_types_are_acknowledged(): void
    {
        $this->postWebhook(['event_id' => 'evt_01txn', 'event_type' => 'transaction.completed', 'occurred_at' => '2026-11-11T10:00:00Z', 'data' => ['id' => 'txn_01abc']])->assertOk();

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(1, DB::table('paddle_events')->count());
    }

    public function test_a_new_subscription_replaces_an_ended_one_but_not_the_reverse(): void
    {
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
        $this->postWebhook($this->paddleEvent('subscription_canceled', $this->user))->assertOk();

        $new = $this->paddleEvent('subscription_created_pro', $this->user, ['id' => 'sub_02second']);
        $new['event_id'] = 'evt_02second_created';
        $new['occurred_at'] = '2026-12-12T10:00:00Z';
        $this->postWebhook($new)->assertOk();
        $this->assertSame('sub_02second', Subscription::query()->sole()->paddle_subscription_id);
        $this->assertSame(Plan::PRO, $this->plan());

        // A late event of the first, ended subscription
        $late = $this->paddleEvent('subscription_canceled', $this->user);
        $late['event_id'] = 'evt_01first_late';
        $late['occurred_at'] = '2026-12-13T10:00:00Z';
        $this->postWebhook($late)->assertOk();
        $this->assertSame('sub_02second', Subscription::query()->sole()->paddle_subscription_id);
        $this->assertSame(Plan::PRO, $this->plan());
    }

    public function test_malformed_signed_event_is_rejected(): void
    {
        $this->postWebhook('not json')->assertStatus(400);
        $this->postWebhook(['event_type' => 'subscription.created'])->assertStatus(400);
    }

    public function test_webhook_is_404_without_billing(): void
    {
        config(['billing.enabled' => false]);

        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertNotFound();
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_webhook_needs_no_session_or_csrf_token(): void
    {
        $this->assertGuest();
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();
    }
}
