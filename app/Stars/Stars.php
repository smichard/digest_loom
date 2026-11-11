<?php

namespace App\Stars;

use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Each user has their own stars, keyed by post URL.
 * A star holds a snapshot of the post so stars outlive pruned posts.
 */
class Stars
{
    protected const int MAX_DESCRIPTION_LENGTH = 500;

    public function __construct(
        protected Quota $quota,
    ) {
    }

    /**
     * Store the snapshot unless the URL is already starred, which keeps the first copy and its star time.
     * @throws QuotaExceeded
     */
    public function star(User $user, array $snapshot, int $starredAt): void
    {
        $url = $snapshot['url'];
        if ($user->starredPosts()->where('url', $url)->exists()) {
            return;
        }
        $this->quota->ensureCanStar($user);

        $feed = is_array($snapshot['feed'] ?? null) ? $snapshot['feed'] : [];
        $feeds = is_array($snapshot['feeds'] ?? null) ? $snapshot['feeds'] : [];

        $user->starredPosts()->create([
            'url' => $url,
            'title' => $snapshot['title'],
            'description' => mb_substr($snapshot['description'] ?? '', 0, self::MAX_DESCRIPTION_LENGTH),
            'published_at' => intval($snapshot['published_at'] ?? 0),
            'thumbnail' => $this->keepThumbnail($snapshot['thumbnail'] ?? '', $user, $url),
            'source' => $snapshot['source'] ?? '',
            'feed' => [
                ...$this->feedSummary($feed),
                'tags' => array_values(array_filter($feed['tags'] ?? [], 'is_string')),
                'favicon' => $this->stringValue($feed, 'favicon'),
            ],
            'feeds' => array_values(array_map(
                fn ($groupFeed) => $this->feedSummary(is_array($groupFeed) ? $groupFeed : []),
                $feeds
            )),
            'starred_at' => $starredAt,
        ]);
    }

    public function unstar(User $user, string $url): void
    {
        $starred = $user->starredPosts()->where('url', $url)->first();
        if ($starred) {
            if (str_starts_with($starred->thumbnail, 'starred/')) {
                Storage::disk('public')->delete($starred->thumbnail);
            }
            $starred->delete();
        }
    }

    /**
     * Copy the post's thumbnail so it survives post pruning. Returns the copy's path, or '' when there is none.
     * The file name includes the user ID, so unstarring never deletes another user's copy.
     */
    protected function keepThumbnail(string $thumbnail, User $user, string $url): string
    {
        if (!preg_match('/^thumbs\/[A-Za-z0-9_\/-]+\.([A-Za-z0-9]+)$/', $thumbnail, $match)) {
            return '';
        }

        $storage = Storage::disk('public');
        if (!$storage->exists($thumbnail)) {
            return '';
        }

        $copy = 'starred/' . $user->id . '-' . sha1($url) . '.' . strtolower($match[1]);
        $storage->copy($thumbnail, $copy);

        return $copy;
    }

    /**
     * @return array{name: string, color: string, url: string}
     */
    protected function feedSummary(array $feed): array
    {
        return [
            'name' => $this->stringValue($feed, 'name'),
            'color' => $this->stringValue($feed, 'color'),
            'url' => $this->stringValue($feed, 'url'),
        ];
    }

    protected function stringValue(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : '';
    }
}
