<?php

namespace Tests\Feature\Admin;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class OverridesTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected function feedLimitHolds(User $user, int $total): bool
    {
        try {
            app(Quota::class)->ensureCanSaveFeeds($user, $total);
            return true;
        } catch (QuotaExceeded) {
            return false;
        }
    }

    public function test_override_a_limit(): void
    {
        $this->enableBilling();
        config(['billing.pro.feeds' => 300]);
        $user = User::factory()->create(['limit_feeds' => 1000]);
        $other = User::factory()->create();
        $this->subscribe($user);
        $this->subscribe($other);

        $this->assertTrue($this->feedLimitHolds($user, 1000));
        $this->assertFalse($this->feedLimitHolds($user, 1001));
        $this->assertTrue($this->feedLimitHolds($other, 300));
        $this->assertFalse($this->feedLimitHolds($other, 301));
    }

    public function test_clear_an_override(): void
    {
        $this->enableBilling();
        config(['billing.pro.feeds' => 300]);
        $user = User::factory()->create(['limit_feeds' => 1000]);
        $this->subscribe($user);
        $this->assertSame(1000, Quota::limitFor($user, 'feeds'));

        $user->forceFill(['limit_feeds' => null])->save();

        $this->assertSame(300, Quota::limitFor($user, 'feeds'));
    }

    public function test_override_on_the_free_plan(): void
    {
        $this->enableBilling();
        $user = User::factory()->create(['limit_starred' => 2000]);

        $plan = Entitlements::for($user);

        $this->assertSame(Plan::FREE, $plan->name);
        $this->assertSame(['feeds' => 3, 'starred' => 2000, 'shared' => 20, 'ai_generations_per_day' => 100], $plan->limits);
        $this->assertFalse($plan->has('ai'));
    }

    public function test_zero_is_unlimited(): void
    {
        $this->enableBilling();
        $user = User::factory()->create(['limit_feeds' => 0, 'limit_ai_per_day' => 0]);

        $this->assertTrue($this->feedLimitHolds($user, 100000));
        $this->assertNull(app(Quota::class)->generationsLeft($user));
    }

    public function test_overrides_apply_without_billing_on_top_of_the_limit_values(): void
    {
        config(['limits.feeds' => 50, 'limits.shared' => 8]);
        $user = User::factory()->create(['limit_feeds' => 70, 'comp_plan' => 'premium']);

        $plan = Entitlements::for($user);

        $this->assertSame(Plan::SELF_HOSTED, $plan->name);
        $this->assertSame(70, $plan->limit('feeds'));
        $this->assertSame(8, $plan->limit('shared'));
    }

    public function test_complimentary_pro_and_premium_with_billing_active(): void
    {
        $this->enableBilling();
        config(['billing.pro.feeds' => 30]);
        $pro = User::factory()->create(['comp_plan' => 'pro']);
        $premium = User::factory()->create(['comp_plan' => 'premium']);

        $plan = Entitlements::for($pro);
        $this->assertSame(Plan::PRO, $plan->name);
        $this->assertSame(30, $plan->limit('feeds'));
        $this->assertTrue($plan->has('ai'));
        $this->assertTrue($plan->has('digest'));
        $this->assertTrue($plan->complimentary);
        $this->assertFalse($plan->isPaid());
        $this->assertSame('Pro (complimentary)', $plan->label());

        $plan = Entitlements::for($premium);
        $this->assertSame(Plan::PREMIUM, $plan->name);
        $this->assertSame(150, $plan->limit('feeds'));
        $this->assertSame('Publisher (complimentary)', $plan->label());
    }

    public function test_complimentary_plan_has_no_effect_without_billing(): void
    {
        config(['limits.feeds' => 50]);
        $user = User::factory()->create(['comp_plan' => 'premium']);

        $plan = Entitlements::for($user);

        $this->assertSame(Plan::SELF_HOSTED, $plan->name);
        $this->assertFalse($plan->complimentary);
        $this->assertSame(50, $plan->limit('feeds'));
    }

    public function test_premium_subscription_wins_over_complimentary_pro(): void
    {
        $this->enableBilling();
        $user = User::factory()->create(['comp_plan' => 'pro']);
        $this->subscribe($user, 'premium');

        $plan = Entitlements::for($user);

        $this->assertSame(Plan::PREMIUM, $plan->name);
        $this->assertFalse($plan->complimentary);
        $this->assertTrue($plan->isPaid());
    }

    public function test_complimentary_premium_wins_over_a_pro_subscription(): void
    {
        $this->enableBilling();
        $user = User::factory()->create(['comp_plan' => 'premium']);
        $this->subscribe($user, 'pro');

        $this->assertSame('Publisher (complimentary)', Entitlements::for($user)->label());
    }

    public function test_plan_menu_shows_the_complimentary_plan(): void
    {
        $this->enableBilling();
        Http::fake(['*' => Http::response(['data' => ['unit_price' => ['amount' => '900', 'currency_code' => 'EUR']]])]);
        $this->actingAsUser(User::factory()->create(['comp_plan' => 'premium', 'email_verified_at' => now()]));

        $this->get('/settings/plan')->assertInertia(fn (Assert $page) => $page
            ->where('plan.current', 'premium')
            ->where('plan.label', 'Publisher (complimentary)')
            ->where('plan.paid', false)
            ->where('plan.subscription', null));
    }

    public function test_a_subscriber_covered_by_a_complimentary_plan_cannot_buy_a_second_subscription(): void
    {
        $this->enableBilling();
        Http::preventStrayRequests();
        $user = $this->actingAsUser(User::factory()->create(['comp_plan' => 'premium', 'email_verified_at' => now()]));
        $this->subscribe($user, 'pro');

        $this->get('/billing/checkout?plan=pro&interval=monthly')->assertRedirect('settings/plan');
    }
}
