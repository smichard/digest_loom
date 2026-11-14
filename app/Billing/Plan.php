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
     * @param array{sharing: bool, ai: bool, digest: bool, newsletter: bool, favorites_page: bool} $features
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
     * What the plan includes, for the Plan menu, in the landing page's wording. Every plan has the MCP Server and starring.
     * @return string[]
     */
    public function featureLabels(): array
    {
        $labels = ['MCP Server', 'Article starring'];
        foreach (['sharing' => 'Sharing with AI-generated texts', 'digest' => 'Personal email digest'] as $feature => $label) {
            if ($this->has($feature)) {
                $labels[] = $label;
            }
        }
        if ($this->has('favorites_page')) {
            $labels[] = 'Public favorites page and feed';
        }
        if ($this->has('newsletter')) {
            $labels[] = 'Newsletter editions to recipients';
            $labels[] = 'Public newsletter archive';
        }

        return $labels;
    }

    /**
     * The small line above the plan's name in the Plan menu, e.g. "THE ESSENTIALS".
     */
    public function eyebrow(): string
    {
        return match ($this->name) {
            self::FREE => 'THE ESSENTIALS',
            self::PRO => 'A MORE POWERFUL ROUTINE',
            self::PREMIUM => 'FROM READING TO PUBLISHING',
            default => '',
        };
    }

    /**
     * The one-line tagline under the plan's name in the Plan menu.
     */
    public function tagline(): string
    {
        return match ($this->name) {
            self::FREE => 'Make room for the sources that matter most.',
            self::PRO => 'For readers who collect, connect, and share insights.',
            self::PREMIUM => 'Turn your curated insights into something worth following.',
            default => '',
        };
    }

    /**
     * The lead-in above a paid plan's features, e.g. "Everything in Starter, plus".
     */
    public function includes(): ?string
    {
        $below = match ($this->name) {
            self::PRO => self::FREE,
            self::PREMIUM => self::PRO,
            default => null,
        };

        return $below === null ? null : 'Everything in ' . Billing::planLabel($below) . ', plus';
    }

    /**
     * The plan's feed limit as the Plan menu writes it, e.g. "Up to 50 feeds".
     */
    public function feedsText(): string
    {
        $feeds = $this->limit('feeds');

        return $feeds > 0 ? "Up to {$feeds} feeds" : 'Unlimited feeds';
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

    public static function favoritesPageMessage(): string
    {
        return 'The favorites page is part of ' . Billing::planName() . '.';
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
            'favorites_page' => self::favoritesPageMessage(),
            default => self::aiMessage(),
        };
    }
}
