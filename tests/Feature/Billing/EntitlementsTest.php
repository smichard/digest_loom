<?php

namespace Tests\Feature\Billing;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class EntitlementsTest extends TestCase
{
    use InteractsWithBilling;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_billing_off_gives_the_limit_values_and_every_feature(): void
    {
        config(['limits.feeds' => 0, 'limits.starred' => 7, 'limits.shared' => 8, 'limits.ai_generations_per_day' => 9]);
        // A leftover canceled subscription changes nothing
        $this->subscribe($this->user, attributes: ['status' => 'canceled']);

        $plan = Entitlements::for($this->user);

        $this->assertSame(Plan::SELF_HOSTED, $plan->name);
        $this->assertSame(['feeds' => 0, 'starred' => 7, 'shared' => 8, 'ai_generations_per_day' => 9], $plan->limits);
        foreach (['sharing', 'ai', 'digest', 'newsletter'] as $feature) {
            $this->assertTrue($plan->has($feature), $feature);
        }
        $this->assertFalse($plan->isPaid());
    }

    public function test_free_plan_defaults(): void
    {
        $this->enableBilling();

        $plan = Entitlements::for($this->user);

        $this->assertSame(Plan::FREE, $plan->name);
        $this->assertSame(['feeds' => 3, 'starred' => 500, 'shared' => 20, 'ai_generations_per_day' => 100], $plan->limits);
        $this->assertFalse($plan->has('sharing'));
        $this->assertFalse($plan->has('ai'));
        $this->assertFalse($plan->has('digest'));
        $this->assertFalse($plan->has('newsletter'));
        $this->assertSame('Starter', $plan->label());
    }

    public function test_free_plan_features_are_configurable(): void
    {
        $this->enableBilling();
        config(['billing.free.sharing' => true, 'billing.free.ai' => true, 'billing.free.digest' => true, 'billing.free.feeds' => 5]);

        $plan = Entitlements::for($this->user);

        $this->assertTrue($plan->has('sharing'));
        $this->assertTrue($plan->has('ai'));
        $this->assertTrue($plan->has('digest'));
        $this->assertSame(5, $plan->limit('feeds'));
    }

    public function test_pro_price_gives_50_feeds_sharing_and_the_digest_but_no_newsletter(): void
    {
        $this->enableBilling();
        $this->subscribe($this->user, 'pro', ['price_id' => self::PRICES['pro']['yearly']]);

        $plan = Entitlements::for($this->user);

        $this->assertSame(Plan::PRO, $plan->name);
        $this->assertSame(['feeds' => 50, 'starred' => 5000, 'shared' => 500, 'ai_generations_per_day' => 100], $plan->limits);
        $this->assertTrue($plan->has('sharing'));
        $this->assertTrue($plan->has('ai'));
        $this->assertTrue($plan->has('digest'));
        $this->assertFalse($plan->has('newsletter'));
        $this->assertTrue($plan->isPaid());
        $this->assertSame('Pro', $plan->label());
    }

    public function test_premium_price_gives_150_feeds_and_the_newsletter(): void
    {
        $this->enableBilling();
        $this->subscribe($this->user, 'premium', ['price_id' => self::PRICES['premium']['yearly']]);

        $plan = Entitlements::for($this->user);

        $this->assertSame(Plan::PREMIUM, $plan->name);
        $this->assertSame(150, $plan->limit('feeds'));
        $this->assertSame(5000, $plan->limit('starred'));
        foreach (['sharing', 'ai', 'digest', 'newsletter'] as $feature) {
            $this->assertTrue($plan->has($feature), $feature);
        }
        $this->assertSame('Publisher', $plan->label());
    }

    public function test_a_complimentary_publisher_has_the_newsletter(): void
    {
        $this->enableBilling();
        $this->user->forceFill(['comp_plan' => Plan::PREMIUM])->save();

        $plan = Entitlements::for($this->user);

        $this->assertTrue($plan->has('newsletter'));
        $this->assertTrue($plan->has('sharing'));
        $this->assertSame('Publisher (complimentary)', $plan->label());
    }

    public function test_feature_notes_name_the_cheapest_plan_with_the_feature(): void
    {
        $this->assertSame('The share list is part of Pro.', Plan::sharingMessage());
        $this->assertSame('The newsletter is part of Publisher.', Plan::newsletterMessage());
    }

    public function test_an_unknown_price_gives_pro(): void
    {
        $this->enableBilling();
        $this->subscribe($this->user, attributes: ['price_id' => 'pri_retired']);

        $this->assertSame(Plan::PRO, Entitlements::for($this->user)->name);
    }

    public function test_a_non_entitling_subscription_gives_free(): void
    {
        $this->enableBilling();
        $this->subscribe($this->user, 'premium', ['status' => 'paused']);

        $this->assertSame(Plan::FREE, Entitlements::for($this->user)->name);
    }

    public function test_the_subscription_is_looked_up_once_per_request_and_changes_are_seen(): void
    {
        $this->enableBilling();
        $subscription = $this->subscribe($this->user);

        DB::enableQueryLog();
        Entitlements::for($this->user);
        Entitlements::for($this->user);
        $this->assertCount(1, DB::getQueryLog());

        $subscription->update(['status' => 'canceled']);
        $this->assertSame(Plan::FREE, Entitlements::for($this->user)->name);
    }

    public function test_limits_follow_the_current_config(): void
    {
        $this->enableBilling();
        Entitlements::for($this->user);

        config(['billing.free.feeds' => 4]);

        $this->assertSame(4, Entitlements::for($this->user)->limit('feeds'));
    }
}
