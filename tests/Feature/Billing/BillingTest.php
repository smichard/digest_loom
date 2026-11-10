<?php

namespace Tests\Feature\Billing;

use App\Billing\Billing;
use Illuminate\Support\Facades\Log;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class BillingTest extends TestCase
{
    use InteractsWithBilling;

    public function test_self_hosted_installations_have_no_billing(): void
    {
        $this->assertFalse(Billing::active());

        // Complete Paddle settings alone don't turn it on
        $this->enableBilling();
        config(['billing.enabled' => false]);
        $this->assertFalse(Billing::active());
    }

    public function test_enabled_with_complete_settings_is_active(): void
    {
        $this->enableBilling();

        $this->assertTrue(Billing::active());
        $this->assertSame([], Billing::missingSettings());
    }

    public function test_incomplete_settings_keep_billing_off_and_log_the_missing_setting_once(): void
    {
        $this->enableBilling();
        config(['billing.paddle.webhook_secret' => '']);
        Log::shouldReceive('warning')->once()->withArgs(fn (string $message, array $context) => $context === ['missing' => ['PADDLE_WEBHOOK_SECRET']]);

        $this->assertFalse(Billing::active());
        $this->assertFalse(Billing::active());
    }

    public function test_every_price_is_required(): void
    {
        $this->enableBilling();
        config(['billing.paddle.prices.premium.yearly' => ' ', 'billing.paddle.environment' => 'live']);

        $this->assertSame(['PADDLE_PRICE_PREMIUM_YEARLY', 'PADDLE_ENVIRONMENT'], Billing::missingSettings());
        $this->assertFalse(Billing::active());
    }

    public function test_prices_map_to_their_plan(): void
    {
        $this->enableBilling();

        $this->assertSame('pro', Billing::planOfPrice('pri_01pro_yearly'));
        $this->assertSame('premium', Billing::planOfPrice('pri_01premium_monthly'));
        $this->assertNull(Billing::planOfPrice('pri_unknown'));
        $this->assertNull(Billing::planOfPrice(null));
    }

    public function test_plan_names_are_configurable(): void
    {
        $this->assertSame('Starter', Billing::planLabel('free'));
        $this->assertSame('Publisher', Billing::planLabel('premium'));

        config(['billing.free_plan_name' => 'Basic', 'billing.plan_name' => 'Plus', 'billing.premium_plan_name' => 'Max']);

        $this->assertSame('Basic', Billing::planLabel('free'));
        $this->assertSame('Plus', Billing::planLabel('pro'));
        $this->assertSame('Max', Billing::planLabel('premium'));
    }
}
