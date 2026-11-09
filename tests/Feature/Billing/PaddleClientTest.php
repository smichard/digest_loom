<?php

namespace Tests\Feature\Billing;

use App\Billing\BillingException;
use App\Billing\PaddleClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\InteractsWithBilling;
use Tests\TestCase;

/**
 * Every call against a faked Paddle API. The tests never reach Paddle: unfaked requests fail.
 */
final class PaddleClientTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected PaddleClient $paddle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        Http::preventStrayRequests();
        $this->paddle = new PaddleClient();
    }

    protected function verifiedUser(): User
    {
        return User::factory()->create(['email' => 'ada@example.com', 'email_verified_at' => now()]);
    }

    public function test_environment_selects_the_api_host(): void
    {
        $this->assertSame('https://sandbox-api.paddle.com', $this->paddle->baseUrl());
        config(['billing.paddle.environment' => 'production']);
        $this->assertSame('https://api.paddle.com', $this->paddle->baseUrl());
    }

    public function test_ensure_customer_creates_one_by_verified_email_and_stores_it(): void
    {
        Http::fake(['sandbox-api.paddle.com/customers' => Http::response(['data' => ['id' => 'ctm_01new']], 201)]);
        $user = $this->verifiedUser();

        $this->assertSame('ctm_01new', $this->paddle->ensureCustomer($user));
        $this->assertSame('ctm_01new', $user->fresh()?->paddle_customer_id);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://sandbox-api.paddle.com/customers'
            && $request->hasHeader('Authorization', 'Bearer pdl_sdbx_apikey_test')
            && $request->data() === ['email' => 'ada@example.com']);

        // Stored: no second request
        $this->paddle->ensureCustomer($user);
        Http::assertSentCount(1);
    }

    public function test_existing_customer_is_looked_up_by_email(): void
    {
        Http::fake([
            'sandbox-api.paddle.com/customers?*' => Http::response(['data' => [['id' => 'ctm_01existing', 'email' => 'ada@example.com']]]),
            'sandbox-api.paddle.com/customers' => Http::response(['error' => [
                'type' => 'request_error',
                'code' => 'customer_already_exists',
                'detail' => 'Customer email conflicts with existing customer ID ctm_01existing.',
            ]], 409),
        ]);
        $user = $this->verifiedUser();

        $this->assertSame('ctm_01existing', $this->paddle->ensureCustomer($user));
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://sandbox-api.paddle.com/customers?email=ada%40example.com');
    }

    public function test_ensure_customer_needs_a_verified_email(): void
    {
        Http::fake();

        $this->expectException(BillingException::class);
        try {
            $this->paddle->ensureCustomer(User::factory()->create(['email_verified_at' => null]));
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_create_transaction_links_the_account_and_returns_the_checkout_url(): void
    {
        Http::fake(['sandbox-api.paddle.com/transactions' => Http::response(['data' => [
            'id' => 'txn_01abc',
            'status' => 'ready',
            'checkout' => ['url' => 'https://rss.example.com/billing/pay?_ptxn=txn_01abc'],
        ]], 201)]);

        $url = $this->paddle->createTransaction('ctm_01new', 'pri_01pro_monthly', 42);

        $this->assertSame('https://rss.example.com/billing/pay?_ptxn=txn_01abc', $url);
        Http::assertSent(fn (Request $request) => $request->data() === [
            'items' => [['price_id' => 'pri_01pro_monthly', 'quantity' => 1]],
            'customer_id' => 'ctm_01new',
            'collection_mode' => 'automatic',
            'custom_data' => ['user_id' => '42'],
        ]);
    }

    public function test_change_price_patches_the_subscription_prorated(): void
    {
        Http::fake(['sandbox-api.paddle.com/subscriptions/sub_01abc' => Http::response(['data' => ['id' => 'sub_01abc', 'status' => 'active']])]);

        $this->paddle->changePrice('sub_01abc', 'pri_01premium_monthly');

        Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && $request->data() === [
            'items' => [['price_id' => 'pri_01premium_monthly', 'quantity' => 1]],
            'proration_billing_mode' => 'prorated_immediately',
        ]);
    }

    public function test_portal_session_returns_the_overview_url(): void
    {
        Http::fake(['sandbox-api.paddle.com/customers/ctm_01new/portal-sessions' => Http::response(['data' => [
            'id' => 'cpls_01abc',
            'customer_id' => 'ctm_01new',
            'urls' => ['general' => ['overview' => 'https://customer-portal.paddle.com/cpl_01abc?action=overview&token=t'], 'subscriptions' => []],
        ]], 201)]);

        $this->assertSame('https://customer-portal.paddle.com/cpl_01abc?action=overview&token=t', $this->paddle->portalSession('ctm_01new'));
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->body() === '{}');
    }

    public function test_cancel_now_cancels_immediately(): void
    {
        Http::fake(['sandbox-api.paddle.com/subscriptions/sub_01abc/cancel' => Http::response(['data' => ['id' => 'sub_01abc', 'status' => 'canceled']])]);

        $this->paddle->cancelNow('sub_01abc');

        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->data() === ['effective_from' => 'immediately']);
    }

    public function test_error_responses_become_billing_exceptions_with_the_paddle_code(): void
    {
        Http::fake(['*' => Http::response(['error' => ['type' => 'request_error', 'code' => 'subscription_locked_pending_changes', 'detail' => 'Subscription is locked.']], 400)]);

        try {
            $this->paddle->changePrice('sub_01abc', 'pri_01premium_monthly');
            $this->fail('No exception');
        } catch (BillingException $exception) {
            $this->assertSame('subscription_locked_pending_changes', $exception->paddleCode);
            $this->assertSame(400, $exception->status);
            $this->assertStringContainsString('Subscription is locked.', $exception->getMessage());
        }
    }

    public function test_timeouts_become_billing_exceptions(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->expectException(BillingException::class);
        $this->expectExceptionMessage('Paddle could not be reached');
        $this->paddle->cancelNow('sub_01abc');
    }

    public function test_a_response_without_the_expected_field_is_an_error(): void
    {
        Http::fake(['*' => Http::response(['data' => ['id' => 'txn_01abc']], 201)]);

        $this->expectException(BillingException::class);
        $this->paddle->createTransaction('ctm_01new', 'pri_01pro_monthly', 42);
    }

    public function test_price_is_formatted_and_cached(): void
    {
        Http::fake(['sandbox-api.paddle.com/prices/pri_01pro_monthly' => Http::response(['data' => [
            'id' => 'pri_01pro_monthly',
            'unit_price' => ['amount' => '900', 'currency_code' => 'EUR'],
            'billing_cycle' => ['interval' => 'month', 'frequency' => 1],
        ]])]);

        $this->assertSame(['amount' => '9.00', 'currency' => 'EUR'], $this->paddle->price('pri_01pro_monthly'));
        $this->assertSame(['amount' => '9.00', 'currency' => 'EUR'], $this->paddle->price('pri_01pro_monthly'));
        Http::assertSentCount(1);
    }

    public function test_price_failure_is_null(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'not_found']], 404)]);

        $this->assertNull($this->paddle->price('pri_missing'));
    }
}
