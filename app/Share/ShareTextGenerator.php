<?php

namespace App\Share;

use App\Config\AppSettings;
use App\Models\SharedPost;

/**
 * Asks the configured AI provider for a post about a shared post, written for one network.
 * The provider, key and the network's prompt are the settings of the user who owns the share list entry.
 */
class ShareTextGenerator
{
    protected const int TIMEOUT_SECONDS = 60;

    public function __construct(
        protected AiClient $ai,
    ) {
    }

    /**
     * @throws ShareTextException
     */
    public function generate(SharedPost $post, Network $network): string
    {
        $settings = new AppSettings($post->user);

        return $this->ai->complete($settings, $settings->aiSystemPrompt($network), $this->userMessage($post), self::TIMEOUT_SECONDS);
    }

    protected function userMessage(SharedPost $post): string
    {
        return implode("\n", [
            'Article title: ' . $post->title,
            'Article source: ' . ($post->feed['name'] ?? ''),
            'Article content or summary: ' . $post->description,
            'Article URL: ' . $post->url,
        ]);
    }
}
