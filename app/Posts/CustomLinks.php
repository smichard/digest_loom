<?php

namespace App\Posts;

use App\Models\CustomLink;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The rules for a user's own links on a post: validating them, adding them in order,
 * reading a page's links in one query, and removing links whose post is gone.
 */
class CustomLinks
{
    public const int MAX_LINKS_PER_POST = 10;
    public const int MAX_URL_LENGTH = 2048;
    public const int MAX_LABEL_LENGTH = 50;

    /**
     * Add a link at the end of the post's links, within the cap.
     * @throws ValidationException
     */
    public function add(User $user, string $postUrl, string $url, ?string $label = null): CustomLink
    {
        $postUrl = $this->postUrl($postUrl);
        [$url, $label] = $this->normalise($url, $label);
        $hash = self::hash($postUrl);

        return DB::transaction(function () use ($user, $postUrl, $hash, $url, $label) {
            $existing = $user->customLinks()
                ->where('post_hash', $hash)
                ->where('post_url', $postUrl);

            if ($existing->count() >= self::MAX_LINKS_PER_POST) {
                throw ValidationException::withMessages([
                    'url' => 'A post can have ten custom links at most.',
                ]);
            }

            return $user->customLinks()->create([
                'post_url' => $postUrl,
                'post_hash' => $hash,
                'url' => $url,
                'label' => $label,
                'position' => (int) $existing->max('position') + 1,
            ]);
        });
    }

    /**
     * Change a link's URL and label. Its place in the order stays as it was.
     * @throws ValidationException
     */
    public function update(CustomLink $link, string $url, ?string $label = null): CustomLink
    {
        [$url, $label] = $this->normalise($url, $label);
        $link->update(['url' => $url, 'label' => $label]);

        return $link;
    }

    /**
     * Whether the user may attach links to this post: it is in one of their feeds, or they starred or shared it.
     * That keeps a link from being attached to a URL the user only knows.
     */
    public function postAvailableTo(User $user, string $postUrl): bool
    {
        $inFeeds = UserFeed::query()
            ->join('posts', 'posts.feed_id', '=', 'user_feeds.feed_id')
            ->where('user_feeds.user_id', $user->id)
            ->where('posts.url', $postUrl)
            ->exists();

        return $inFeeds
            || $user->starredPosts()->where('url', $postUrl)->exists()
            || $user->sharedPosts()->where('url', $postUrl)->exists();
    }

    /**
     * The user's links on one post, in the order they were added.
     * @return Collection<int, CustomLink>
     */
    public function forPost(User $user, string $postUrl): Collection
    {
        return $user->customLinks()
            ->where('post_hash', self::hash($postUrl))
            ->where('post_url', $postUrl)
            ->get();
    }

    /**
     * The user's links for a page of posts, in one query, grouped by post URL. Posts without links are left out.
     * The full URL is compared after the hash match, so a hash collision cannot show a link on another post.
     * @param  list<string>  $postUrls
     * @return array<string, Collection<int, CustomLink>>
     */
    public function forPosts(User $user, array $postUrls): array
    {
        $hashes = [];
        foreach ($postUrls as $postUrl) {
            $hashes[$postUrl] = self::hash($postUrl);
        }
        if ($hashes === []) {
            return [];
        }

        $links = $user->customLinks()
            ->whereIn('post_hash', array_values($hashes))
            ->get();

        return $links
            ->filter(fn (CustomLink $link): bool => ($hashes[$link->post_url] ?? null) === $link->post_hash)
            ->groupBy(fn (CustomLink $link): string => $link->post_url)
            ->all();
    }

    /**
     * The user's links for a page of posts, keyed by post URL, each a plain array for the client.
     * @param  list<string>  $postUrls
     * @return array<string, list<array<string, mixed>>>
     */
    public function mapForPosts(User $user, array $postUrls): array
    {
        $map = [];
        foreach ($this->forPosts($user, $postUrls) as $postUrl => $links) {
            $map[$postUrl] = $links->map(fn (CustomLink $link): array => $link->toArray())->values()->all();
        }

        return $map;
    }

    /**
     * Delete the links of posts the user can no longer reach: not in any feed any more, and neither starred
     * nor on their share list. Returns the number of links deleted.
     */
    public function pruneOrphans(?User $user = null): int
    {
        return CustomLink::query()
            ->when($user !== null, fn ($query) => $query->where('user_id', $user->id))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('posts')
                ->whereColumn('posts.url', 'custom_links.post_url'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('starred_posts')
                ->whereColumn('starred_posts.user_id', 'custom_links.user_id')
                ->whereColumn('starred_posts.url', 'custom_links.post_url'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('shared_posts')
                ->whereColumn('shared_posts.user_id', 'custom_links.user_id')
                ->whereColumn('shared_posts.url', 'custom_links.post_url'))
            ->delete();
    }

    public static function hash(string $postUrl): string
    {
        return sha1($postUrl);
    }

    /**
     * The link's label, or its domain without a leading "www." when it has none.
     */
    public static function displayLabel(string $url, ?string $label): string
    {
        $label = trim((string) $label);
        if ($label !== '') {
            return $label;
        }

        return self::domain($url) ?: $url;
    }

    public static function domain(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return '';
        }

        return preg_replace('/^www\./i', '', $host) ?? $host;
    }

    /**
     * @return array{0: string, 1: string|null}
     * @throws ValidationException
     */
    protected function normalise(string $url, ?string $label): array
    {
        $url = trim($url);
        $label = trim((string) $label);
        $label = $label === '' ? null : $label;

        if ($url === '') {
            throw ValidationException::withMessages(['url' => 'A link is required.']);
        }
        if (mb_strlen($url) > self::MAX_URL_LENGTH) {
            throw ValidationException::withMessages(['url' => 'The link is too long.']);
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($scheme) || !in_array(strtolower($scheme), ['http', 'https'], true) || !is_string($host) || $host === '') {
            throw ValidationException::withMessages(['url' => 'Only http and https addresses are allowed.']);
        }

        if ($label !== null && mb_strlen($label) > self::MAX_LABEL_LENGTH) {
            throw ValidationException::withMessages(['label' => 'A label has at most 50 characters.']);
        }

        return [$url, $label];
    }

    /**
     * @throws ValidationException
     */
    protected function postUrl(string $postUrl): string
    {
        $postUrl = trim($postUrl);
        if ($postUrl === '' || mb_strlen($postUrl) > self::MAX_URL_LENGTH) {
            throw ValidationException::withMessages(['post_url' => 'The post is not valid.']);
        }

        return $postUrl;
    }
}
