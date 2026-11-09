<?php

namespace Tests;

use App\Billing\Billing;
use App\Models\Subscription;
use App\Models\User;

/**
 * Turns billing on with complete sandbox settings and creates subscriptions, for billing tests.
 */
trait InteractsWithBilling
{
    protected const string WEBHOOK_SECRET = 'pdl_ntfset_test_secret';

    /** @var array<string, array<string, string>> The configured price IDs by plan and interval */
    protected const array PRICES = [
        'pro' => ['monthly' => 'pri_01pro_monthly', 'yearly' => 'pri_01pro_yearly'],
        'premium' => ['monthly' => 'pri_01premium_monthly', 'yearly' => 'pri_01premium_yearly'],
    ];

    protected function setUpInteractsWithBilling(): void
    {
        Billing::resetLog();
    }

    protected function enableBilling(): void
    {
        config([
            'billing.enabled' => true,
            'billing.paddle.environment' => 'sandbox',
            'billing.paddle.api_key' => 'pdl_sdbx_apikey_test',
            'billing.paddle.client_token' => 'test_client_token',
            'billing.paddle.webhook_secret' => self::WEBHOOK_SECRET,
            'billing.paddle.prices' => self::PRICES,
        ]);
    }

    /**
     * Give the user a subscription row, by default an active monthly Pro subscription.
     * @param array<string, mixed> $attributes
     */
    protected function subscribe(User $user, string $plan = 'pro', array $attributes = []): Subscription
    {
        return Subscription::query()->updateOrCreate(['user_id' => $user->id], [
            'paddle_subscription_id' => 'sub_' . $user->id . '_test',
            'status' => Subscription::ACTIVE,
            'price_id' => self::PRICES[$plan]['monthly'],
            'current_period_ends_at' => now()->addMonth(),
            'scheduled_cancel_at' => null,
            'last_event_at' => now()->subMinute(),
            ...$attributes,
        ]);
    }
}
