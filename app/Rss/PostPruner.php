<?php

namespace App\Rss;

use App\Models\Feed;
use App\Models\Post;
use App\Posts\CustomLinks;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class PostPruner
{
    public function __construct(
        protected CustomLinks $customLinks,
    ) {
    }

    /**
     * Prune all posts older than the given number of days.
     * Returns the number of posts deleted.
     */
    public function prune(int $retentionDays): int
    {
        $day = 86400;
        $oldestAcceptable = time() - ($retentionDays * $day);
        $ids = [];

        Post::query()
            ->where('published_at', '<', $oldestAcceptable)
            ->select(['id', 'thumbnail'])
            ->chunk(250, function (Collection $posts) use (&$ids) {
                array_push($ids, ...$posts->pluck('id')->all());
                $this->deletePostsThumbnails($posts);
            });

        foreach (array_chunk($ids, 250) as $idChunk) {
            Post::query()
                ->whereIn('id', $idChunk)
                ->delete();
        }

        // Custom links of the posts that are gone, unless the post is still starred or on a share list
        $this->customLinks->pruneOrphans();

        return count($ids);
    }

    /**
     * Delete all posts of a feed and their thumbnails. Returns the number of posts deleted.
     */
    public function pruneFeed(Feed $feed): int
    {
        $count = 0;

        $feed->posts()
            ->select(['id', 'thumbnail'])
            ->chunkById(250, function (Collection $posts) use (&$count) {
                $this->deletePostsThumbnails($posts);
                Post::query()->whereIn('id', $posts->pluck('id'))->delete();
                $count += $posts->count();
            });

        $this->customLinks->pruneOrphans();

        return $count;
    }

    /**
     * @param Collection<Post> $posts
     */
    protected function deletePostsThumbnails(Collection $posts): void
    {
        $storage = Storage::disk('public');

        foreach ($posts as $post) {
            if ($post->thumbnail && $storage->exists($post->thumbnail)) {
                $storage->delete($post->thumbnail);
            }
        }
    }
}
