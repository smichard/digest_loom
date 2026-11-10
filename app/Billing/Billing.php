<?php

namespace App\Billing;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Whether this installation sells plans through Paddle, and the configured plans and prices.
 */
final class Billing
{
    /** The paid plans and the intervals each one has a price for */
    public const array PAID_PLANS = [Plan::PRO, Plan::PREMIUM];
    public const array INTERVALS = ['monthly', 'yearly'];

    /** The settings billing needs besides BILLING_ENABLED and the prices, by config key and environment variable */
    protected const array REQUIRED = [
        'api_key' => 'PADDLE_API_KEY',
        'client_token' => 'PADDLE_CLIENT_TOKEN',
        'webhook_secret' => 'PADDLE_WEBHOOK_SECRET',
    ];

    /** @var array<string, true> Missing settings already logged by this process */
    protected static array $logged = [];

    /**
     * Only when the operator turned it on and every Paddle setting is there. A missing setting is logged once per
     * process, and billing stays off, so a half-configured installation behaves as a self-hosted one.
     */
    public static function active(): bool
    {
        if (!config('billing.enabled')) {
            return false;
        }

        $missing = self::missingSettings();
        if ($missing === []) {
            return true;
        }

        $key = implode(',', $missing);
        if (!isset(self::$logged[$key])) {
            self::$logged[$key] = true;
            Log::warning('Billing is enabled but stays off because settings are missing', ['missing' => $missing]);
        }

        return false;
    }

    /**
     * The environment variables of missing or invalid Paddle settings.
     * @return string[]
     */
    public static function missingSettings(): array
    {
        $missing = [];
        foreach (self::REQUIRED as $key => $variable) {
            if (trim((string) config("billing.paddle.{$key}")) === '') {
                $missing[] = $variable;
            }
        }
        foreach (self::PAID_PLANS as $plan) {
            foreach (self::INTERVALS as $interval) {
                if (self::priceId($plan, $interval) === '') {
                    $missing[] = 'PADDLE_PRICE_' . strtoupper($plan) . '_' . strtoupper($interval);
                }
            }
        }
        if (!in_array(config('billing.paddle.environment'), ['sandbox', 'production'], true)) {
            $missing[] = 'PADDLE_ENVIRONMENT';
        }

        return $missing;
    }

    /**
     * The configured Paddle price ID of a paid plan and interval, or '' when there is none.
     */
    public static function priceId(string $plan, string $interval): string
    {
        return trim((string) config("billing.paddle.prices.{$plan}.{$interval}"));
    }

    /**
     * The paid plan a Paddle price belongs to, or null for a price that isn't configured.
     */
    public static function planOfPrice(?string $priceId): ?string
    {
        foreach (self::PAID_PLANS as $plan) {
            foreach (self::INTERVALS as $interval) {
                if ($priceId !== null && $priceId !== '' && self::priceId($plan, $interval) === $priceId) {
                    return $plan;
                }
            }
        }

        return null;
    }

    /**
     * The interval ("monthly" or "yearly") of a configured price, or null.
     */
    public static function intervalOfPrice(?string $priceId): ?string
    {
        foreach (self::PAID_PLANS as $plan) {
            foreach (self::INTERVALS as $interval) {
                if ($priceId !== null && $priceId !== '' && self::priceId($plan, $interval) === $priceId) {
                    return $interval;
                }
            }
        }

        return null;
    }

    /**
     * The display name of a plan, e.g. "Pro".
     */
    public static function planLabel(string $plan): string
    {
        return match ($plan) {
            Plan::FREE => trim((string) config('billing.free_plan_name')) ?: 'Starter',
            Plan::PREMIUM => trim((string) config('billing.premium_plan_name')) ?: 'Publisher',
            default => self::planName(),
        };
    }

    /**
     * The paid plan's name, e.g. "Pro", which upgrade notes name as the plan with sharing, AI share texts and the digest.
     */
    public static function planName(): string
    {
        return trim((string) config('billing.plan_name')) ?: 'Pro';
    }

    /**
     * Cancel the account's subscription at Paddle with immediate effect, before the account is deleted, so a deleted
     * account is never charged again. Also a paused subscription, which could resume, and also when billing was
     * turned off since, as long as the API key is there. Throws when Paddle refuses or can't be reached; the
     * deletion must then stop.
     * @throws BillingException
     */
    public static function beforeAccountDeletion(User $user): void
    {
        $subscription = $user->subscription()->first();
        if ($subscription === null || $subscription->status === Subscription::CANCELED) {
            return;
        }
        if (trim((string) config('billing.paddle.api_key')) === '') {
            Log::warning('Account with a Paddle subscription deleted without cancelling it: PADDLE_API_KEY is not set', ['user_id' => $user->id, 'subscription_id' => $subscription->paddle_subscription_id]);
            return;
        }

        app(PaddleClient::class)->cancelNow($subscription->paddle_subscription_id);
    }

    /**
     * Forget which missing settings were logged, for tests.
     */
    public static function resetLog(): void
    {
        self::$logged = [];
    }
}
