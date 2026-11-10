<?php

namespace App\Config;

use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Database\Eloquent\Collection;

class ConfiguredFeedProvider
{
    /**
     * @param ConfiguredFeed[] $feeds
     */
    protected function __construct(
        protected array $feeds,
        protected bool $trackAccess,
    ) {
    }

    /**
     * @param bool $trackAccess False for reads that aren't a user looking, such as a digest, so they don't keep
     *                          otherwise unused posts alive
     */
    public static function forUser(User $user, bool $trackAccess = true): self
    {
        $userFeeds = UserFeed::query()
            ->with('feed')
            ->whereBelongsTo($user)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        // The favicon is stored on the shared feed, so its site follows the same rule as allFollowed()
        $sites = UserFeed::query()
            ->whereIn('feed_id', $userFeeds->pluck('feed_id'))
            ->where('site', '!=', '')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->unique('feed_id')
            ->pluck('site', 'feed_id');

        return new self(
            $userFeeds->map(fn (UserFeed $userFeed) => self::configuredFeed($userFeed, $sites[$userFeed->feed_id] ?? ''))->all(),
            $trackAccess,
        );
    }

    /**
     * Every shared feed followed by at least one user, with the oldest configured non-empty site.
     */
    public static function allFollowed(): self
    {
        $userFeeds = UserFeed::query()
            ->with('feed')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('feed_id');

        $feeds = $userFeeds->map(function (Collection $followers): ConfiguredFeed {
            /** @var UserFeed $oldest */
            $oldest = $followers->first();
            /** @var UserFeed|null $siteSource */
            $siteSource = $followers->first(fn (UserFeed $userFeed) => $userFeed->site !== '');

            return self::configuredFeed($oldest, $siteSource?->site ?? '');
        })->values()->all();

        // A scheduled refresh is not a user access and must not keep unused posts alive.
        return new self($feeds, false);
    }

    protected static function configuredFeed(UserFeed $userFeed, ?string $site = null): ConfiguredFeed
    {
        $feed = $userFeed->feed;

        return new ConfiguredFeed(
            $feed,
            $userFeed->name,
            $feed->url,
            $userFeed->color,
            array_map(fn (string $tag) => '#' . $tag, $userFeed->tags),
            $userFeed->hidden,
            $site ?? $userFeed->site,
        );
    }

    /**
     * @param ConfiguredFeed[] $feeds
     */
    protected function updateLastAccessedForFeeds(array $feeds): void
    {
        if (!$this->trackAccess) {
            return;
        }

        $ids = array_map(fn (ConfiguredFeed $feed) => $feed->feed->id, $feeds);

        if (empty($ids)) {
            return;
        }

        Feed::query()->whereIn('id', $ids)->update([
            'last_accessed_at' => time(),
        ]);
    }

    public function getAll(): ConfiguredFeedList
    {
        $this->updateLastAccessedForFeeds($this->feeds);
        return new ConfiguredFeedList($this->feeds);
    }

    public function getVisible(): ConfiguredFeedList
    {
        $feeds = array_filter($this->feeds, function (ConfiguredFeed $feed) {
            return !$feed->hidden;
        });

        $this->updateLastAccessedForFeeds($feeds);
        return new ConfiguredFeedList($feeds);
    }

    public function get(string $feedUrl): ?ConfiguredFeed
    {
        foreach ($this->feeds as $feed) {
            if ($feed->url === $feedUrl) {
                $this->updateLastAccessedForFeeds([$feed]);
                return $feed;
            }
        }

        return null;
    }

    public function getAsList(string $feedUrl): ConfiguredFeedList
    {
        $feed = $this->get($feedUrl);
        $feeds = $feed ? [$feed] : [];
        return new ConfiguredFeedList($feeds);
    }

    public function getForTag(string $tag): ConfiguredFeedList
    {
        $feeds = array_filter($this->feeds, function (ConfiguredFeed $feed) use ($tag) {
            return in_array($tag, $feed->tags);
        });

        $this->updateLastAccessedForFeeds($feeds);
        return new ConfiguredFeedList($feeds);
    }
}
