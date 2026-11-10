<?php

namespace App\Http\Controllers;

use App\Config\PublicStorage;
use App\Models\StarredPost;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Publishes a user's starred posts as an RSS 2.0 feed, built fresh on every request.
 * Feed readers have no session, so the feed is only served with a user's secret feed token.
 */
class StarredFeedController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = $request->query('token');
        // 404 rather than 401, so the URL doesn't reveal that a feed exists; a suspended account's feed is gone too
        $user = is_string($token) && $token !== '' ? User::query()->where('feed_token', $token)->first() : null;
        if (!$user || $user->isSuspended()) {
            abort(404);
        }

        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk('public');

        $items = $user->starredPosts()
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

        $newest = $user->starredPosts()->max('starred_at');

        return response()
            ->view('starred-feed', [
                'title' => config('app.name') . ' – Starred',
                'selfUrl' => url('favorites') . '?' . http_build_query(['token' => $token]),
                'items' => $items,
                'buildDate' => date(DATE_RSS, $newest ?: time()),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'no-cache');
    }
}
