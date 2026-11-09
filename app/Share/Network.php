<?php

namespace App\Share;

use App\Config\AppSettings;

/**
 * A social network a share text is written for. The cases are in display order (alphabetical).
 */
enum Network: string
{
    case Bluesky = 'bluesky';
    case LinkedIn = 'linkedin';
    case Mastodon = 'mastodon';
    case Threads = 'threads';

    public function label(): string
    {
        return match ($this) {
            self::Bluesky => 'Bluesky',
            self::LinkedIn => 'LinkedIn',
            self::Mastodon => 'Mastodon',
            self::Threads => 'Threads',
        };
    }

    /**
     * The settings key of the network's instructions. LinkedIn keeps the key from before there were several networks.
     */
    public function promptKey(): string
    {
        return $this === self::LinkedIn ? 'ai_system_prompt' : 'ai_system_prompt_' . $this->value;
    }

    public function defaultPrompt(): string
    {
        return match ($this) {
            self::Bluesky => AppSettings::DEFAULT_BLUESKY_SYSTEM_PROMPT,
            self::LinkedIn => AppSettings::DEFAULT_AI_SYSTEM_PROMPT,
            self::Mastodon => AppSettings::DEFAULT_MASTODON_SYSTEM_PROMPT,
            self::Threads => AppSettings::DEFAULT_THREADS_SYSTEM_PROMPT,
        };
    }

    /**
     * All networks as {value, label}, in display order.
     * @param Network[]|null $networks
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(?array $networks = null): array
    {
        return array_map(fn (self $network) => ['value' => $network->value, 'label' => $network->label()], $networks ?? self::cases());
    }
}
