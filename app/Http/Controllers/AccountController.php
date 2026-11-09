<?php

namespace App\Http\Controllers;

use App\Config\AppSettings;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The Account menu's actions. The menu itself is rendered with the other settings menus.
 */
class AccountController extends Controller
{
    /**
     * Replace the feed token; the old /favorites URL stops working at once.
     */
    public function regenerateFeedToken(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['feed_token' => User::newFeedToken()])->save();

        return response()->json(['feed_url' => url('favorites') . '?' . http_build_query(['token' => $user->feed_token])]);
    }

    /**
     * Download a copy of the signed-in user's data as JSON. Secrets (the AI API key, the feed token, sign-in and
     * session tokens) and image files are not part of it. The quotas keep it small enough to build in memory.
     */
    public function export(Request $request, AppSettings $settings): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = [
            'format' => 'rss-export',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => $user->email !== null && $user->email_verified_at !== null,
                'sign_in_method' => $user->auth_provider,
                'created_at' => $user->created_at->toIso8601String(),
            ],
            'feeds' => $user->feeds()->with('feed')->get()->map(fn (UserFeed $userFeed) => [
                'title' => $userFeed->name,
                'url' => $userFeed->feed->url,
                'tags' => $userFeed->tags,
                'color' => $userFeed->color,
                'hidden' => $userFeed->hidden,
                'picture_origin' => $userFeed->site,
            ])->all(),
            'starred_posts' => $user->starredPosts()->orderBy('starred_at')->orderBy('id')->get()->map(fn (StarredPost $post) => [
                ...$this->post($post),
                'starred_at' => self::time($post->starred_at),
            ])->all(),
            'share_list' => $user->sharedPosts()->with('texts')->orderBy('shared_at')->orderBy('id')->get()->map(fn (SharedPost $post) => [
                ...$this->post($post),
                'shared_at' => self::time($post->shared_at),
                'texts' => $post->texts->map(fn (ShareText $text) => [
                    'network' => $text->network->value,
                    'text' => $text->text,
                    'status' => $text->status,
                    'error' => $text->error,
                ])->all(),
            ])->all(),
            'settings' => (object) $settings->exportable(),
        ];

        $name = Str::slug((string) config('app.name')) . '-export-' . now()->format('Y-m-d') . '.json';

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The details of a starred or shared post. Its thumbnail is a stored image, so it is left out.
     * @return array{url: string, title: string, description: string, published_at: string|null, source: string, feed: string}
     */
    protected function post(StarredPost|SharedPost $post): array
    {
        return [
            'url' => $post->url,
            'title' => $post->title,
            'description' => $post->description,
            'published_at' => self::time($post->published_at),
            'source' => $post->source,
            'feed' => is_string($post->feed['name'] ?? null) ? $post->feed['name'] : '',
        ];
    }

    protected static function time(int $timestamp): ?string
    {
        return $timestamp > 0 ? Carbon::createFromTimestamp($timestamp)->toIso8601String() : null;
    }
}
