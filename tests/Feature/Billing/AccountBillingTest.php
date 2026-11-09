<?php

namespace Tests\Feature\Billing;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\InteractsWithBilling;
use Tests\TestCase;

/**
 * Account deletion cancels the subscription first; the data export contains it without Paddle's IDs.
 */
final class AccountBillingTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        config(['mail.configured' => true, 'app.url' => 'https://rss.example']);
        Http::preventStrayRequests();
        Mail::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['name' => 'dana', 'email_verified_at' => now(), 'paddle_customer_id' => 'ctm_01abc']));
    }

    protected function deleteAccount(): TestResponse
    {
        return $this->deleteJson('/settings/account', ['confirm' => 'dana']);
    }

    public function test_delete_subscribed_account(): void
    {
        Http::fake(['sandbox-api.paddle.com/subscriptions/*/cancel' => Http::response(['data' => ['status' => 'canceled']])]);
        $subscription = $this->subscribe($this->user, 'premium');

        $this->deleteAccount()->assertOk();

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === "https://sandbox-api.paddle.com/subscriptions/{$subscription->paddle_subscription_id}/cancel"
            && $request->data() === ['effective_from' => 'immediately']);
        $this->assertNull($this->user->fresh());
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_paddle_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
        $this->subscribe($this->user);
        $this->user->starredPosts()->create(['url' => 'https://example.com/a', 'title' => 'A', 'description' => '', 'published_at' => 1, 'thumbnail' => '', 'source' => '', 'feed' => [], 'feeds' => [], 'starred_at' => time()]);

        $this->deleteAccount()
            ->assertUnprocessable()
            ->assertJson(['message' => 'Your subscription could not be cancelled. Try again in a moment.']);

        $this->assertNotNull($this->user->fresh());
        $this->assertSame(1, $this->user->starredPosts()->count());
        $this->assertSame(1, Subscription::query()->count());
        Mail::assertNothingSent();
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_paddle_refusal_also_keeps_the_account(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'forbidden', 'detail' => 'No']], 403)]);
        $this->subscribe($this->user);

        $this->deleteAccount()->assertUnprocessable();
        $this->assertNotNull($this->user->fresh());
    }

    public function test_canceled_subscription_needs_no_paddle_call(): void
    {
        Http::fake();
        $this->subscribe($this->user, attributes: ['status' => 'canceled']);

        $this->deleteAccount()->assertOk();

        Http::assertNothingSent();
        $this->assertNull($this->user->fresh());
    }

    public function test_paused_subscription_is_cancelled_too(): void
    {
        Http::fake(['*' => Http::response(['data' => ['status' => 'canceled']])]);
        $this->subscribe($this->user, attributes: ['status' => 'paused']);

        $this->deleteAccount()->assertOk();

        Http::assertSentCount(1);
    }

    public function test_subscription_is_cancelled_after_billing_was_turned_off(): void
    {
        config(['billing.enabled' => false]);
        Http::fake(['*' => Http::response(['data' => ['status' => 'canceled']])]);
        $this->subscribe($this->user);

        $this->deleteAccount()->assertOk();

        Http::assertSentCount(1);
    }

    public function test_without_api_key_the_account_is_deleted_and_the_subscription_logged(): void
    {
        config(['billing.enabled' => false, 'billing.paddle.api_key' => '']);
        Http::fake();
        $this->subscribe($this->user);

        $this->deleteAccount()->assertOk();

        Http::assertNothingSent();
        $this->assertNull($this->user->fresh());
    }

    public function test_later_canceled_webhook_for_the_deleted_account_is_acknowledged(): void
    {
        Http::fake(['*' => Http::response(['data' => ['status' => 'canceled']])]);
        $this->subscribe($this->user);
        $userId = $this->user->id;
        $this->deleteAccount()->assertOk();

        $event = $this->paddleEvent('subscription_canceled', data: ['custom_data' => ['user_id' => (string) $userId], 'customer_id' => 'ctm_01abc']);
        $this->postWebhook($event)->assertOk();

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_export_contains_the_subscription_without_paddle_ids(): void
    {
        Carbon::setTestNow('2027-01-10 12:00:00');
        $this->subscribe($this->user, attributes: ['current_period_ends_at' => '2027-01-31 08:00:00']);

        $response = $this->get('/settings/account/export')->assertOk();

        $this->assertSame([
            'plan' => 'Pro',
            'interval' => 'monthly',
            'status' => 'active',
            'current_period_ends_at' => '2027-01-31T08:00:00+00:00',
            'scheduled_cancel_at' => null,
            'created_at' => '2027-01-10T12:00:00+00:00',
        ], $response->json('subscription'));
        $this->assertStringNotContainsString('ctm_', $response->getContent());
        $this->assertStringNotContainsString('sub_', $response->getContent());
        $this->assertStringNotContainsString('pri_', $response->getContent());
        Carbon::setTestNow();
    }

    public function test_export_without_subscription(): void
    {
        $this->get('/settings/account/export')->assertOk()->assertJsonPath('subscription', null);
    }
}
