<?php

namespace App\Billing;

/**
 * A user's plan: its limits (0 = unlimited) and features.
 */
final readonly class Plan
{
    /** Billing is off: today's LIMIT_* values and every feature */
    public const string SELF_HOSTED = 'self_hosted';
    public const string FREE = 'free';
    public const string PRO = 'pro';
    public const string PREMIUM = 'premium';

    /**
     * @param array{feeds: int, starred: int, shared: int, ai_generations_per_day: int} $limits
     * @param array{ai: bool, digest: bool} $features
     */
    public function __construct(
        public string $name,
        public array $limits,
        public array $features,
    ) {
    }

    /**
     * Whether the plan comes from a paid subscription.
     */
    public function isPaid(): bool
    {
        return in_array($this->name, Billing::PAID_PLANS, true);
    }

    public function limit(string $name): int
    {
        return max(0, (int) ($this->limits[$name] ?? 0));
    }

    public function has(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    public function label(): string
    {
        return Billing::planLabel($this->name);
    }

    /**
     * Why AI share texts are refused on this plan, e.g. "AI share texts are part of Pro."
     */
    public static function aiMessage(): string
    {
        return 'AI share texts are part of ' . Billing::planName() . '.';
    }

    public static function digestMessage(): string
    {
        return 'The digest is part of ' . Billing::planName() . '.';
    }
}
