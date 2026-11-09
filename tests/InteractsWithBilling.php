<?php

namespace Tests;

use App\Billing\Billing;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Testing\TestResponse;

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

    /**
     * A Paddle webhook payload from tests/Fixtures/paddle, for the given account.
     * @param array<string, mixed> $data Values replacing those of the payload's data
     * @return array<string, mixed>
     */
    protected function paddleEvent(string $fixture, ?User $user = null, array $data = []): array
    {
        $event = json_decode((string) file_get_contents(base_path("tests/Fixtures/paddle/{$fixture}.json")), true);
        if ($user !== null) {
            $event['data']['custom_data'] = ['user_id' => (string) $user->id];
        }
        $event['data'] = array_replace($event['data'], $data);

        return $event;
    }

    /**
     * Send a webhook as Paddle does, signed with the given secret at the given time (now by default).
     * @param array<string, mixed>|string $event
     */
    protected function postWebhook(array|string $event, ?string $secret = self::WEBHOOK_SECRET, ?int $timestamp = null): TestResponse
    {
        $body = is_string($event) ? $event : (string) json_encode($event);
        $timestamp ??= time();
        $headers = ['Content-Type' => 'application/json'];
        if ($secret !== null) {
            $headers['Paddle-Signature'] = "ts={$timestamp};h1=" . hash_hmac('sha256', "{$timestamp}:{$body}", $secret);
        }

        return $this->call('POST', '/billing/paddle/webhook', [], [], [], $this->transformHeadersToServerVars($headers), $body);
    }
}
