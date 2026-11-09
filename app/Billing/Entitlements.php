<?php

namespace App\Billing;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Resolves a user's plan from the stored subscription state and the configured limits. Bound per request (scoped),
 * so the subscription is looked up once per user and request; saving or deleting a subscription forgets the user's
 * entry. Only the lookup is memoised, so the limits always follow the current config.
 */
class Entitlements
{
    /** @var array<int, string> The plan of the user's subscription (free without an entitling one), by user ID */
    protected array $plans = [];

    public static function for(User $user): Plan
    {
        return app(self::class)->resolve($user);
    }

    public function resolve(User $user): Plan
    {
        if (!Billing::active()) {
            return self::plan(Plan::SELF_HOSTED);
        }

        return self::plan($this->plans[$user->id] ??= $this->subscribedPlan($user));
    }

    public function forget(int $userId): void
    {
        unset($this->plans[$userId]);
    }

    /**
     * A plan's limits and features. Without billing the LIMIT_* values and every feature, so self-hosted
     * installations keep today's behaviour.
     */
    public static function plan(string $name): Plan
    {
        $limits = [
            'feeds' => (int) config('limits.feeds'),
            'starred' => (int) config('limits.starred'),
            'shared' => (int) config('limits.shared'),
            'ai_generations_per_day' => (int) config('limits.ai_generations_per_day'),
        ];

        return match ($name) {
            Plan::FREE => new Plan(Plan::FREE, [
                ...$limits,
                'feeds' => (int) config('billing.free.feeds'),
                'starred' => (int) config('billing.free.starred'),
                'shared' => (int) config('billing.free.shared'),
            ], [
                'ai' => (bool) config('billing.free.ai'),
                'digest' => (bool) config('billing.free.digest'),
            ]),
            Plan::PRO, Plan::PREMIUM => new Plan($name, [...$limits, 'feeds' => (int) config("billing.{$name}.feeds")], ['ai' => true, 'digest' => true]),
            default => new Plan(Plan::SELF_HOSTED, $limits, ['ai' => true, 'digest' => true]),
        };
    }

    /**
     * The plan of an entitling subscription by its price, free without one. An unknown price (one retired in Paddle,
     * for example) gives the cheaper paid plan.
     */
    protected function subscribedPlan(User $user): string
    {
        $subscription = Subscription::query()->where('user_id', $user->id)->first();
        if (!$subscription?->isEntitling()) {
            return Plan::FREE;
        }

        $plan = Billing::planOfPrice($subscription->price_id);
        if ($plan === null) {
            Log::warning('Subscription has a price of no configured plan, treated as Pro', ['user_id' => $user->id, 'price_id' => $subscription->price_id]);
            return Plan::PRO;
        }

        return $plan;
    }
}
