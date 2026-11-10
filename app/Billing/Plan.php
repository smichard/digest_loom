<?php

namespace App\Billing;

/**
 * A user's plan: its limits (0 = unlimited) and features. A complimentary plan was granted by an administrator
 * rather than bought.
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
     * @param array{sharing: bool, ai: bool, digest: bool, newsletter: bool} $features
     */
    public function __construct(
        public string $name,
        public array $limits,
        public array $features,
        public bool $complimentary = false,
    ) {
    }

    /**
     * Whether the plan comes from a paid subscription, which a complimentary plan doesn't.
     */
    public function isPaid(): bool
    {
        return !$this->complimentary && in_array($this->name, Billing::PAID_PLANS, true);
    }

    /**
     * The plan with some of its limits replaced.
     * @param array<string, int> $limits
     */
    public function withLimits(array $limits): self
    {
        return new self($this->name, [...$this->limits, ...$limits], $this->features, $this->complimentary);
    }

    /**
     * The plan as granted by an administrator.
     */
    public function asComplimentary(): self
    {
        return new self($this->name, $this->limits, $this->features, true);
    }

    public function limit(string $name): int
    {
        return max(0, (int) ($this->limits[$name] ?? 0));
    }

    public function has(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    /**
     * What the plan includes, for the Plan menu. Every plan has starring.
     * @return string[]
     */
    public function featureLabels(): array
    {
        $labels = ['Starring'];
        foreach (['sharing' => 'Sharing with AI share texts', 'digest' => 'Email digest', 'newsletter' => 'Newsletter'] as $feature => $label) {
            if ($this->has($feature)) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    /**
     * The display name, e.g. "Pro" or "Publisher (complimentary)".
     */
    public function label(): string
    {
        return Billing::planLabel($this->name) . ($this->complimentary ? ' (complimentary)' : '');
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

    public static function sharingMessage(): string
    {
        return 'The share list is part of ' . Billing::planName() . '.';
    }

    public static function newsletterMessage(): string
    {
        return 'The newsletter is part of ' . Billing::planLabel(self::PREMIUM) . '.';
    }

    /**
     * The upgrade note of a feature the plan lacks.
     */
    public static function featureMessage(string $feature): string
    {
        return match ($feature) {
            'sharing' => self::sharingMessage(),
            'digest' => self::digestMessage(),
            'newsletter' => self::newsletterMessage(),
            default => self::aiMessage(),
        };
    }
}
