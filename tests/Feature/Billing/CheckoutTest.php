<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class CheckoutTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        Http::preventStrayRequests();
        $this->user = $this->actingAsUser(User::factory()->create(['email' => 'ada@example.com', 'email_verified_at' => now()]));
    }

    protected function fakePaddle(): void
    {
        Http::fake([
            'sandbox-api.paddle.com/customers' => Http::response(['data' => ['id' => 'ctm_01new']], 201),
            'sandbox-api.paddle.com/transactions' => Http::response(['data' => ['id' => 'txn_01abc', 'checkout' => ['url' => 'http://localhost/billing/pay?_ptxn=txn_01abc']]], 201),
        ]);
    }

    public function test_self_hosted(): void
    {
        config(['billing.enabled' => false]);
        Http::fake();

        $this->get('/billing/checkout?plan=pro&interval=monthly')->assertNotFound();
        $this->get('/billing/pay')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_successful_checkout_redirects_to_paddles_checkout(): void
    {
        $this->fakePaddle();

        $this->get('/billing/checkout?plan=premium&interval=yearly')->assertRedirect('http://localhost/billing/pay?_ptxn=txn_01abc');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://sandbox-api.paddle.com/transactions'
            && $request['items'] === [['price_id' => 'pri_01premium_yearly', 'quantity' => 1]]
            && $request['customer_id'] === 'ctm_01new'
            && $request['custom_data'] === ['user_id' => (string) $this->user->id]);
        $this->assertSame('ctm_01new', $this->user->fresh()?->paddle_customer_id);
    }

    public function test_without_verified_email(): void
    {
        Http::fake();
        $this->user->forceFill(['email_verified_at' => null])->save();

        $this->get('/billing/checkout?plan=pro&interval=monthly')->assertRedirect('settings/plan?checkout=email');
        Http::assertNothingSent();
    }

    public function test_unknown_plan_or_interval_goes_back_to_the_menu(): void
    {
        Http::fake();

        $this->get('/billing/checkout?plan=gold&interval=monthly')->assertRedirect('settings/plan');
        $this->get('/billing/checkout?plan=pro&interval=weekly')->assertRedirect('settings/plan');
        $this->get('/billing/checkout')->assertRedirect('settings/plan');
        Http::assertNothingSent();
    }

    public function test_subscriber_gets_no_second_subscription(): void
    {
        Http::fake();
        $this->subscribe($this->user);

        $this->get('/billing/checkout?plan=premium&interval=monthly')->assertRedirect('settings/plan');
        Http::assertNothingSent();
    }

    public function test_paddle_failure_goes_back_to_the_menu(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'internal_error', 'detail' => 'Down']], 500)]);

        $this->get('/billing/checkout?plan=pro&interval=monthly')->assertRedirect('settings/plan?checkout=failed');
    }

    public function test_checkout_needs_a_session(): void
    {
        auth()->logout();

        $this->get('/billing/checkout?plan=pro&interval=monthly')->assertRedirect(url('login'));
        $this->get('/billing/pay?_ptxn=txn_01abc')->assertRedirect(url('login'));
    }

    public function test_pay_page_loads_paddle_js_without_inline_script(): void
    {
        $html = $this->get('/billing/pay?_ptxn=txn_01abc')->assertOk()->getContent();

        $this->assertStringContainsString('<script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>', $html);
        $this->assertStringContainsString('data-token="test_client_token"', $html);
        $this->assertStringContainsString('data-environment="sandbox"', $html);
        $this->assertStringContainsString('data-success-url="http://localhost/settings/plan?checkout=success"', $html);
        $this->assertStringContainsString('data-cancel-url="http://localhost/settings/plan"', $html);
        // Every script has a src: the page works under a policy without 'unsafe-inline'
        preg_match_all('/<script\b[^>]*>/i', $html, $scripts);
        $this->assertNotEmpty($scripts[0]);
        foreach ($scripts[0] as $tag) {
            $this->assertStringContainsString('src=', $tag);
        }
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
    }
}
