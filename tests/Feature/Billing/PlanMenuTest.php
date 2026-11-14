<?php

namespace Tests\Feature\Billing;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class PlanMenuTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableBilling();
        Http::preventStrayRequests();
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
    }

    /**
     * Paddle's prices: Pro 9/90 EUR, Publisher 19/190 EUR.
     * @param array<string, mixed> $more
     */
    protected function fakePaddle(array $more = []): void
    {
        $amounts = ['pri_01pro_monthly' => '900', 'pri_01pro_yearly' => '9000', 'pri_01premium_monthly' => '1900', 'pri_01premium_yearly' => '19000'];
        $fakes = $more;
        foreach ($amounts as $id => $amount) {
            $fakes["sandbox-api.paddle.com/prices/{$id}"] = Http::response(['data' => ['id' => $id, 'unit_price' => ['amount' => $amount, 'currency_code' => 'EUR']]]);
        }
        Http::fake($fakes);
    }

    protected function addFeeds(int $count): void
    {
        $rows = array_map(fn (int $n) => ['title' => "Feed {$n}", 'tags' => 'news', 'url' => "https://example.com/{$n}.xml"], range(1, $count));
        config(['billing.enabled' => false]);
        $this->putJson('/settings/feeds', ['rows' => $rows])->assertNoContent();
        config(['billing.enabled' => true]);
    }

    public function test_menu_is_absent_when_billing_is_inactive(): void
    {
        config(['billing.enabled' => false]);
        Http::fake();

        $this->get('/settings')->assertInertia(fn (Assert $page) => $page->where('billing', false)->where('plan', null));
        $this->get('/settings/plan')->assertNotFound();
        $this->get('/billing/portal')->assertNotFound();
        $this->postJson('/billing/change', ['plan' => 'premium', 'interval' => 'monthly'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_other_menus_show_the_plan_entry_without_loading_prices(): void
    {
        Http::fake();

        $this->get('/settings/feeds')->assertInertia(fn (Assert $page) => $page->where('billing', true)->where('plan', null));
        Http::assertNothingSent();
    }

    public function test_free_account(): void
    {
        $this->fakePaddle();
        $this->addFeeds(1);

        $this->get('/settings/plan')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('section', 'plan')
            ->where('plan.current', 'free')
            ->where('plan.label', 'Starter')
            ->where('plan.paid', false)
            ->where('plan.usage.feeds', ['used' => 1, 'limit' => 3])
            ->where('plan.usage.starred', ['used' => 0, 'limit' => 500])
            ->where('plan.usage.shared', ['used' => 0, 'limit' => 20])
            ->where('plan.subscription', null)
            ->where('plan.plans', [
                [
                    'key' => 'free', 'label' => 'Starter',
                    'eyebrow' => 'THE ESSENTIALS',
                    'tagline' => 'Make room for the sources that matter most.',
                    'feeds_text' => 'Up to 3 feeds',
                    'includes' => null,
                    'features' => ['MCP Server', 'Article starring'],
                    'prices' => null,
                    'recommended' => false,
                ],
                [
                    'key' => 'pro', 'label' => 'Pro',
                    'eyebrow' => 'A MORE POWERFUL ROUTINE',
                    'tagline' => 'For readers who collect, connect, and share insights.',
                    'feeds_text' => 'Up to 50 feeds',
                    'includes' => 'Everything in Starter, plus',
                    'features' => ['MCP Server', 'Article starring', 'Sharing with AI-generated texts', 'Personal email digest', 'Public favorites page and feed'],
                    'prices' => ['monthly' => '9.00 EUR', 'yearly' => '90.00 EUR'],
                    'recommended' => true,
                ],
                [
                    'key' => 'premium', 'label' => 'Publisher',
                    'eyebrow' => 'FROM READING TO PUBLISHING',
                    'tagline' => 'Turn your curated insights into something worth following.',
                    'feeds_text' => 'Up to 150 feeds',
                    'includes' => 'Everything in Pro, plus',
                    'features' => ['MCP Server', 'Article starring', 'Sharing with AI-generated texts', 'Personal email digest', 'Public favorites page and feed', 'Newsletter editions to recipients', 'Public newsletter archive'],
                    'prices' => ['monthly' => '19.00 EUR', 'yearly' => '190.00 EUR'],
                    'recommended' => false,
                ],
            ])
            ->where('plan.email_verified', true)
            ->where('plan.can_manage', false));
    }

    public function test_features_per_plan(): void
    {
        $this->fakePaddle();
        $this->subscribe($this->user);
        config(['billing.free.sharing' => true]);

        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page
            ->where('plan.plans.0.features', ['MCP Server', 'Article starring', 'Sharing with AI-generated texts'])
            ->where('plan.plans.1.features', ['MCP Server', 'Article starring', 'Sharing with AI-generated texts', 'Personal email digest', 'Public favorites page and feed'])
            ->where('plan.plans.2.features', ['MCP Server', 'Article starring', 'Sharing with AI-generated texts', 'Personal email digest', 'Public favorites page and feed', 'Newsletter editions to recipients', 'Public newsletter archive']));
    }

    public function test_menu_works_without_paddles_prices(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'internal_error']], 500)]);

        $this->get('/settings/plan')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('plan.plans.1.prices', ['monthly' => null, 'yearly' => null]));
    }

    public function test_cancelled_but_still_paid(): void
    {
        Carbon::setTestNow('2027-01-10 12:00:00');
        $this->fakePaddle();
        $this->user->forceFill(['paddle_customer_id' => 'ctm_01abc'])->save();
        $this->subscribe($this->user, attributes: ['current_period_ends_at' => '2027-01-31 08:00:00', 'scheduled_cancel_at' => '2027-01-31 08:00:00']);

        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page
            ->where('plan.current', 'pro')
            ->where('plan.label', 'Pro')
            ->where('plan.paid', true)
            ->where('plan.usage.feeds.limit', 50)
            ->where('plan.subscription', ['status' => 'active', 'interval' => 'monthly', 'renews_on' => null, 'ends_on' => '2027-01-31', 'then_label' => 'Starter'])
            ->where('plan.can_manage', true));
    }

    public function test_cancelled_subscription_falls_back_to_a_complimentary_plan(): void
    {
        Carbon::setTestNow('2027-01-10 12:00:00');
        $this->fakePaddle();
        $this->user->forceFill(['comp_plan' => Plan::PRO])->save();
        $this->subscribe($this->user, attributes: ['price_id' => 'pri_01premium_monthly', 'scheduled_cancel_at' => '2027-01-31 08:00:00']);

        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page
            ->where('plan.subscription.ends_on', '2027-01-31')
            ->where('plan.subscription.then_label', 'Pro'));
    }

    public function test_renewing_premium_subscription(): void
    {
        $this->fakePaddle();
        $this->subscribe($this->user, 'premium', ['current_period_ends_at' => now()->addDays(20), 'price_id' => self::PRICES['premium']['yearly']]);

        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page
            ->where('plan.current', 'premium')
            ->where('plan.usage.feeds.limit', 150)
            ->where('plan.subscription.interval', 'yearly')
            ->where('plan.subscription.renews_on', now()->addDays(20)->format('Y-m-d')));
    }

    public function test_open_portal(): void
    {
        Http::fake(['sandbox-api.paddle.com/customers/ctm_01abc/portal-sessions' => Http::response(['data' => [
            'urls' => ['general' => ['overview' => 'https://sandbox-customer-portal.paddle.com/cpl_01abc?action=overview&token=t'], 'subscriptions' => []],
        ]], 201)]);
        $this->user->forceFill(['paddle_customer_id' => 'ctm_01abc'])->save();
        $this->subscribe($this->user);

        $this->get('/billing/portal')->assertRedirect('https://sandbox-customer-portal.paddle.com/cpl_01abc?action=overview&token=t');
    }

    public function test_portal_without_customer_or_with_paddle_down(): void
    {
        Http::fake(['*' => Http::response([], 503)]);

        $this->get('/billing/portal')->assertRedirect('settings/plan');
        Http::assertNothingSent();

        $this->user->forceFill(['paddle_customer_id' => 'ctm_01abc'])->save();
        $this->get('/billing/portal')->assertRedirect('settings/plan?portal=failed');
    }

    public function test_upgrade_to_premium(): void
    {
        $this->fakePaddle(['sandbox-api.paddle.com/subscriptions/*' => Http::response(['data' => ['id' => 'sub_01hv8x29kz0t586xy6zn1a62ny', 'status' => 'active']])]);
        Carbon::setTestNow('2026-11-15 12:00:00');
        $this->postWebhook($this->paddleEvent('subscription_created_pro', $this->user))->assertOk();

        $this->postJson('/billing/change', ['plan' => 'premium', 'interval' => 'monthly'])->assertOk()->assertExactJson(['plan' => 'premium']);

        Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
            && $request->url() === 'https://sandbox-api.paddle.com/subscriptions/sub_01hv8x29kz0t586xy6zn1a62ny'
            && $request['items'] === [['price_id' => 'pri_01premium_monthly', 'quantity' => 1]]
            && $request['proration_billing_mode'] === 'prorated_immediately');
        // Not before the webhook confirms it
        $this->assertSame(Plan::PRO, Entitlements::for($this->user)->name);

        $this->postWebhook($this->paddleEvent('subscription_updated_premium', $this->user))->assertOk();
        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page->where('plan.current', 'premium')->where('plan.label', 'Publisher'));
    }

    public function test_down_to_pro_with_many_feeds(): void
    {
        $this->fakePaddle(['sandbox-api.paddle.com/subscriptions/*' => Http::response(['data' => ['id' => 'sub_01hv8x29kz0t586xy6zn1a62ny']])]);
        Carbon::setTestNow('2026-11-21 12:00:00');
        $this->postWebhook($this->paddleEvent('subscription_updated_premium', $this->user))->assertOk();
        $this->addFeeds(60);

        $this->postJson('/billing/change', ['plan' => 'pro', 'interval' => 'yearly'])->assertOk();
        $downgrade = $this->paddleEvent('subscription_created_pro', $this->user);
        $downgrade['event_id'] = 'evt_01downgrade';
        $downgrade['event_type'] = 'subscription.updated';
        $downgrade['occurred_at'] = '2026-11-21T12:00:00Z';
        $downgrade['data']['items'][0]['price']['id'] = 'pri_01pro_yearly';
        $this->postWebhook($downgrade)->assertOk();

        $this->assertSame(Plan::PRO, Entitlements::for($this->user)->name);
        $this->assertSame(60, $this->user->feeds()->count());
        $rows = array_map(fn (int $n) => ['title' => "Feed {$n}", 'tags' => 'news', 'url' => "https://example.com/{$n}.xml"], range(1, 51));
        $this->putJson('/settings/feeds', ['rows' => $rows])->assertUnprocessable()->assertJson(['message' => 'You can follow at most 50 feeds.']);
        $this->assertSame(60, $this->user->feeds()->count());
    }

    public function test_paddle_refuses_the_change(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'subscription_locked_pending_changes', 'detail' => 'Locked']], 400)]);
        $this->subscribe($this->user);

        $this->postJson('/billing/change', ['plan' => 'premium', 'interval' => 'monthly'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plan' => 'Your plan could not be changed. Try again in a moment.']);
        $this->assertSame(self::PRICES['pro']['monthly'], $this->user->subscription()->first()?->price_id);
    }

    public function test_change_needs_a_paid_subscription_and_another_plan(): void
    {
        Http::fake();

        $this->postJson('/billing/change', ['plan' => 'premium', 'interval' => 'monthly'])->assertUnprocessable()->assertJsonValidationErrors(['plan' => 'Choose Upgrade to start a subscription.']);
        $this->subscribe($this->user, attributes: ['status' => 'canceled']);
        $this->postJson('/billing/change', ['plan' => 'premium', 'interval' => 'monthly'])->assertUnprocessable();

        $this->subscribe($this->user);
        $this->postJson('/billing/change', ['plan' => 'pro', 'interval' => 'yearly'])->assertUnprocessable()->assertJsonValidationErrors(['plan' => 'You are already on Pro.']);
        $this->postJson('/billing/change', ['plan' => 'gold', 'interval' => 'monthly'])->assertUnprocessable()->assertJsonValidationErrors('plan');
        Http::assertNothingSent();
    }
}
