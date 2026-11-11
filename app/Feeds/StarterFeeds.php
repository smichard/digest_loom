<?php

namespace App\Feeds;

use Illuminate\Support\Facades\Log;

/**
 * The installation's starter feeds from config/starter_feeds.php, validated. Bad entries are skipped with a log line,
 * so a typo in STARTER_FEEDS never breaks sign-in.
 */
class StarterFeeds
{
    public const string DEFAULT_TAG = 'recommended';

    /** The list when STARTER_FEEDS is not set; tags default to DEFAULT_TAG */
    public const array DEFAULTS = [
        ['title' => 'Ars Technica', 'url' => 'https://feeds.arstechnica.com/arstechnica/index'],
        ['title' => 'TechCrunch Artificial Intelligence', 'url' => 'https://techcrunch.com/tag/artificial-intelligence/feed/'],
        ['title' => 'MIT News Computers', 'url' => 'https://news.mit.edu/topic/mitcomputers-rss.xml'],
    ];

    /**
     * @return array<int, array{title: string, url: string, tags: string[]}>
     */
    public static function list(): array
    {
        $configured = config('starter_feeds.feeds');
        if (is_string($configured)) {
            if ($configured === '') {
                return [];
            }
            $configured = json_decode($configured, true);
            if (!is_array($configured)) {
                Log::warning('STARTER_FEEDS is not a valid JSON list; no starter feeds are added.');
                return [];
            }
        }

        $feeds = [];
        foreach ($configured as $i => $entry) {
            $feed = self::valid($entry);
            if ($feed === null) {
                Log::warning("STARTER_FEEDS entry {$i} is invalid and skipped.");
                continue;
            }
            $feeds[] = $feed;
        }

        return $feeds;
    }

    /**
     * @return array{title: string, url: string, tags: string[]}|null
     */
    private static function valid(mixed $entry): ?array
    {
        if (!is_array($entry)) {
            return null;
        }
        $title = $entry['title'] ?? null;
        $url = $entry['url'] ?? null;
        $tags = $entry['tags'] ?? [self::DEFAULT_TAG];
        if (!is_string($title) || $title === '' || mb_strlen($title) > 250) {
            return null;
        }
        if (!is_string($url) || strlen($url) > 250 || !preg_match('/^https?:\/\/\S+$/i', $url)) {
            return null;
        }
        // Tags follow the Feeds menu: not empty, no whitespace or #
        if (!is_array($tags) || $tags === []) {
            return null;
        }
        foreach ($tags as $tag) {
            if (!is_string($tag) || $tag === '' || preg_match('/[\s#]/', $tag)) {
                return null;
            }
        }

        return ['title' => $title, 'url' => $url, 'tags' => array_values($tags)];
    }
}
