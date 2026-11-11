<?php

namespace App\Mcp;

use App\Config\ConfiguredFeed;
use App\Config\ConfiguredFeedList;
use App\Config\ConfiguredFeedProvider;
use App\Models\Post;
use App\Models\User;
use App\Rss\PostProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Mcp\ResponseFactory;

/**
 * The user's own posts for the tools. A post is in scope when its feed is one of the user's feeds; any other ID, also
 * another user's, is simply not found.
 */
class UserPosts
{
    public const int EXCERPT_LENGTH = 200;

    protected ConfiguredFeedProvider $provider;

    public function __construct(
        protected User $user,
        protected string $timezone,
    ) {
        // Reading for a tool is not a user looking at the page, so it doesn't keep unused posts alive
        $this->provider = ConfiguredFeedProvider::forUser($user, trackAccess: false);
    }

    /**
     * The feeds a tool is limited to: one feed (by ID, name or URL), the feeds with a tag, or the default list.
     * A feed or tag the user doesn't have gives a NOT_FOUND result instead.
     */
    public function select(?string $feed, ?string $tag, ConfiguredFeedList $default): ConfiguredFeedList|ResponseFactory
    {
        if (($feed ?? '') !== '') {
            $configured = $this->feed($feed);

            return $configured ? $this->provider->getAsList($configured->url) : Failure::response(Failure::NOT_FOUND, "You have no feed \"{$feed}\". Use list_feeds to see them.");
        }
        if (($tag ?? '') !== '') {
            $feeds = $this->provider->getForTag('#' . ltrim($tag, '#'));

            return $feeds->isEmpty() ? Failure::response(Failure::NOT_FOUND, "None of your feeds has the tag \"{$tag}\". Use list_tags to see them.") : $feeds;
        }

        return $default;
    }

    public function provider(): ConfiguredFeedProvider
    {
        return $this->provider;
    }

    /**
     * The feeds with this ID (of the shared feed), name or URL, or null.
     */
    public function feed(string $reference): ?ConfiguredFeed
    {
        foreach ($this->provider->getAll() as $feed) {
            if ((string) $feed->feed->id === $reference || $feed->url === $reference || mb_strtolower($feed->name) === mb_strtolower($reference)) {
                return $feed;
            }
        }

        return null;
    }

    /**
     * The posts with these IDs that are in scope, by ID.
     * @param int[] $ids
     * @return Collection<int, Post>
     */
    public function find(array $ids): Collection
    {
        /** @var Collection<int, Post> $posts */
        $posts = Post::query()
            ->whereIn('id', $ids)
            ->whereIn('feed_id', $this->provider->getAll()->getFeedIds())
            ->get()
            ->keyBy('id');

        return $posts;
    }

    /**
     * A page of posts newest first, duplicates across feeds collapsed as in the app.
     * @return array{posts: array<int, array<string, mixed>>, has_more: bool}
     */
    public function page(ConfiguredFeedList $feeds, ?callable $condition, int $page, int $limit): array
    {
        ['posts' => $posts, 'hasMore' => $hasMore] = (new PostProvider())->getLatest($feeds, $limit, $page, $condition);
        $starred = $this->user->starredPosts()->whereIn('url', $posts->pluck('url'))->pluck('url')->flip();

        return [
            'posts' => $posts->map(fn (Post $post) => $this->summary($post, isset($starred[$post->url])))->values()->all(),
            'has_more' => $hasMore,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Post $post, bool $starred): array
    {
        /** @var ConfiguredFeed|array $feed */
        $feed = $post->getAttribute('feed');

        return [
            'id' => $post->id,
            'title' => $post->title,
            'url' => $post->url,
            'feed' => $feed instanceof ConfiguredFeed ? $feed->name : '',
            'tags' => $feed instanceof ConfiguredFeed ? array_map(fn (string $tag) => ltrim($tag, '#'), $feed->tags) : [],
            'published_at' => $this->time((int) $post->published_at),
            'excerpt' => Text::plain($post->description, self::EXCERPT_LENGTH),
            'starred' => $starred,
        ];
    }

    /**
     * The time in the account time zone as ISO 8601, null for a post without a date.
     */
    public function time(int $timestamp): ?string
    {
        return $timestamp > 0 ? CarbonImmutable::createFromTimestamp($timestamp, $this->timezone)->toIso8601String() : null;
    }

    /**
     * Posts published in [$start, $end), or without a date and first seen then. Either end may be open.
     */
    public static function between(?CarbonImmutable $start, ?CarbonImmutable $end): callable
    {
        return fn (Builder $query) => $query->where(fn (Builder $where) => $where
            ->where(fn (Builder $dated) => $dated
                ->when($start, fn (Builder $q) => $q->where('published_at', '>=', $start->getTimestamp()))
                ->when($end, fn (Builder $q) => $q->where('published_at', '<', $end->getTimestamp())))
            ->orWhere(fn (Builder $undated) => $undated
                ->where('published_at', '<=', 0)
                ->when($start, fn (Builder $q) => $q->where('created_at', '>=', $start->utc()))
                ->when($end, fn (Builder $q) => $q->where('created_at', '<', $end->utc()))));
    }
}
