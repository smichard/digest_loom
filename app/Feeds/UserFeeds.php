<?php

namespace App\Feeds;

use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;

/**
 * Following a feed: the shared feed row and the user's entry for it.
 */
class UserFeeds
{
    /**
     * The shared feed for a URL, created when nobody followed it before. A feed that lost its followers is kept.
     */
    public static function findOrCreateFeed(string $url): Feed
    {
        $feed = Feed::query()->where('url', $url)->first();
        if (!$feed) {
            $feed = (new Feed())->newQuery()->forceCreate([
                'url' => $url,
                'last_fetched_at' => 0,
                'last_accessed_at' => 0,
            ]);
        }

        return $feed;
    }

    /**
     * Add a feed at the end of the user's list. Returns null when the user already follows the URL.
     * @param string[] $tags
     */
    public function follow(User $user, string $title, string $url, array $tags): ?UserFeed
    {
        $feed = self::findOrCreateFeed($url);
        if ($user->feeds()->where('feed_id', $feed->id)->exists()) {
            return null;
        }

        if ($feed->followers_lost_at !== null) {
            $feed->forceFill(['followers_lost_at' => null])->save();
        }

        return $user->feeds()->create([
            'feed_id' => $feed->id,
            'name' => $title,
            'color' => '',
            'tags' => $tags,
            'hidden' => false,
            'site' => '',
            'position' => ($user->feeds()->max('position') ?? -1) + 1,
        ]);
    }
}
