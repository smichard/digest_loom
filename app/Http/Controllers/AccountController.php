<?php

namespace App\Http\Controllers;

use App\Config\AppSettings;
use App\Mail\AccountDeleted;
use App\Models\AccountToken;
use App\Models\DigestDelivery;
use App\Models\Feed;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
     * Download a copy of the signed-in user's data as JSON, including the digest settings and the history of sent
     * digests. Secrets (the AI API key, the feed token, sign-in and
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
            'digest_deliveries' => $user->digestDeliveries()->orderBy('period_start')->get()->map(fn (DigestDelivery $delivery) => [
                'period_start' => $delivery->period_start->toIso8601String(),
                'status' => $delivery->status,
                'item_count' => $delivery->item_count,
                'summary_included' => $delivery->summary_included,
                'sent_at' => $delivery->sent_at?->toIso8601String(),
            ])->all(),
        ];

        $name = Str::slug((string) config('app.name')) . '-export-' . now()->format('Y-m-d') . '.json';

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Delete the signed-in account and everything it owns, once the account name was typed to confirm. The foreign
     * keys remove its feeds list, stars, share list, settings and links; feeds nobody follows any more are left to
     * rss:prune-unfollowed-feeds as when their last follower removes them. Other browsers of the account find no
     * user on their next request and are signed out.
     */
    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($request->input('confirm') !== $user->name) {
            throw ValidationException::withMessages(['confirm' => 'Type your account name to confirm.']);
        }

        $feedIds = $user->feeds()->pluck('feed_id')->all();
        // Only this user's copies: their file names start with the user ID
        $thumbnails = array_merge(
            $user->starredPosts()->where('thumbnail', 'like', 'starred/%')->pluck('thumbnail')->all(),
            $user->sharedPosts()->where('thumbnail', 'like', 'shared/%')->pluck('thumbnail')->all(),
        );
        $notify = config('mail.configured') && $user->email !== null && $user->email_verified_at !== null ? $user->email : null;

        DB::transaction(function () use ($user, $feedIds): void {
            if ($user->auth_provider === User::EMAIL) {
                // Pending sign-in links of the address, also those without the user's ID
                AccountToken::query()->where('purpose', AccountToken::SIGN_IN)->where('email', $user->auth_subject)->delete();
            }
            $user->delete();
            Feed::markUnfollowed($feedIds);
        });

        Storage::disk('public')->delete($thumbnails);
        if ($notify !== null) {
            Mail::to($notify)->send(new AccountDeleted($user->name));
        }

        // Not logout(): it would save a new remember token on the deleted user and so create the row again
        $guard = Auth::guard('web');
        if ($guard instanceof SessionGuard) {
            $guard->logoutCurrentDevice();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['redirect' => url('login')]);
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
