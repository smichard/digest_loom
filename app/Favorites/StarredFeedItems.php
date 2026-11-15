<?php

namespace App\Favorites;

use App\Config\PublicStorage;
use App\Models\StarredPost;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * A user's starred posts as RSS items, newest first, shared by the public feed so its items stay the same wherever the
 * feed is built.
 */
final class StarredFeedItems
{
    /**
     * @return Collection<int, array{title: string, url: string, description: string, category: string, date: string, image: array{url: string, type: string, length: int}|null}>
     */
    public static function for(User $user): Collection
    {
        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk('public');

        return $user->starredPosts()
            ->orderByDesc('starred_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (StarredPost $post) use ($storage) {
                $image = null;
                if ($post->thumbnail && $storage->exists($post->thumbnail)) {
                    $image = [
                        'url' => PublicStorage::bucketUrl($post->thumbnail) ?? asset('storage/' . $post->thumbnail),
                        'type' => $storage->mimeType($post->thumbnail) ?: 'image/jpeg',
                        'length' => $storage->size($post->thumbnail),
                    ];
                }

                return [
                    'title' => $post->title,
                    'url' => $post->url,
                    'description' => $post->description,
                    'category' => $post->feed['name'] ?? '',
                    'date' => date(DATE_RSS, $post->starred_at),
                    'image' => $image,
                ];
            });
    }

    /**
     * The RSS build date: when the newest post was starred, else now.
     */
    public static function buildDate(User $user): string
    {
        return date(DATE_RSS, $user->starredPosts()->max('starred_at') ?: time());
    }
}
