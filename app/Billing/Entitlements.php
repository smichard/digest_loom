<?php

namespace App\Billing;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Resolves a user's plan from the stored subscription state, the complimentary plan and the configured limits, then
 * applies the user's limit overrides. Bound per request (scoped), so the subscription is looked up once per user and
 * request; saving or deleting a subscription forgets the user's entry. Only the lookup is memoised, so the limits
 * always follow the current config, and the complimentary plan and overrides the user model.
 */
class Entitlements
{
    /** @var array<int, string> The plan of the user's subscription (free without an entitling one), by user ID */
    protected array $plans = [];

    public static function for(User $user): Plan
    {
        return app(self::class)->resolve($user);
    }

    /** The plans by rank, for "the higher of" a subscription and a complimentary plan */
    protected const array RANKS = [Plan::FREE => 0, Plan::PRO => 1, Plan::PREMIUM => 2];

    public function resolve(User $user): Plan
    {
        if (!Billing::active()) {
            return self::withOverrides(self::plan(Plan::SELF_HOSTED), $user);
        }

        $subscribed = $this->plans[$user->id] ??= $this->subscribedPlan($user);
        // The complimentary plan has no effect without billing; a subscription to a higher or the same plan wins
        $comp = $user->comp_plan;
        if ($comp !== null && in_array($comp, Billing::PAID_PLANS, true) && self::RANKS[$comp] > (self::RANKS[$subscribed] ?? 0)) {
            return self::withOverrides(self::plan($comp)->asComplimentary(), $user);
        }

        return self::withOverrides(self::plan($subscribed), $user);
    }

    /**
     * Replace the plan's limits the user has an override for (0 = unlimited).
     */
    protected static function withOverrides(Plan $plan, User $user): Plan
    {
        $overrides = [];
        foreach (User::LIMIT_OVERRIDES as $limit => $column) {
            if ($user->{$column} !== null) {
                $overrides[$limit] = (int) $user->{$column};
            }
        }

        return $overrides === [] ? $plan : $plan->withLimits($overrides);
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
                'sharing' => (bool) config('billing.free.sharing'),
                'ai' => (bool) config('billing.free.ai'),
                'digest' => (bool) config('billing.free.digest'),
                'newsletter' => false,
                'favorites_page' => false,
            ]),
            Plan::PRO, Plan::PREMIUM => new Plan($name, [...$limits, 'feeds' => (int) config("billing.{$name}.feeds")], [
                'sharing' => true,
                'ai' => true,
                'digest' => true,
                'newsletter' => $name === Plan::PREMIUM,
                'favorites_page' => true,
            ]),
            default => new Plan(Plan::SELF_HOSTED, $limits, ['sharing' => true, 'ai' => true, 'digest' => true, 'newsletter' => true, 'favorites_page' => true]),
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
