<?php

namespace App\Http\Controllers;

use App\Auth\AccountDeleter;
use App\Billing\Billing;
use App\Billing\BillingException;
use App\Config\AppSettings;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\Newsletter;
use App\Models\NewsletterEdition;
use App\Models\NewsletterItem;
use App\Models\NewsletterRecipient;
use App\Newsletter\NewsletterAuthorPicture;
use App\Billing\Entitlements;
use App\Newsletter\Newsletters;
use App\Newsletter\NewsletterDesign;
use App\Newsletter\NewsletterHeaderImage;
use App\Newsletter\NewsletterProfile;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\StarredPost;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserFeed;
use DateTimeZone;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The Account menu's actions. The menu itself is rendered with the other settings menus.
 */
class AccountController extends Controller
{
    public const string LINKEDIN_MESSAGE = 'Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name.';
    public const string CANCEL_FAILED = 'Your subscription could not be cancelled. Try again in a moment.';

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
     * Save the author's name and LinkedIn profile, the byline of the user's newsletter. Empty clears. Only for accounts
     * that have newsletters or the favorites page; anyone else gets a 404.
     */
    public function updateAuthor(Request $request): JsonResponse
    {
        $user = $this->authorUser();
        $data = $request->validate([
            'author_name' => ['nullable', 'string', 'max:' . Newsletter::MAX_AUTHOR_NAME],
            'author_linkedin' => ['nullable', 'string', 'max:200', 'regex:' . Newsletter::LINKEDIN_PATTERN],
        ], [
            'author_name.max' => 'The name can have at most ' . Newsletter::MAX_AUTHOR_NAME . ' characters.',
            'author_linkedin.max' => self::LINKEDIN_MESSAGE,
            'author_linkedin.regex' => self::LINKEDIN_MESSAGE,
        ]);
        $user->update([
            'author_name' => trim($data['author_name'] ?? '') ?: null,
            'author_linkedin' => trim($data['author_linkedin'] ?? '') ?: null,
        ]);

        return response()->json(self::authorProps($user));
    }

    /**
     * Replace the author's profile picture. It needs no saved newsletter title.
     */
    public function storeAuthorPicture(Request $request, NewsletterAuthorPicture $pictures): JsonResponse
    {
        $user = $this->authorUser();
        $file = $request->validate(['picture' => ['required', 'file']])['picture'];

        $refused = $pictures->store($user, (string) file_get_contents($file->getRealPath()));
        if ($refused !== null) {
            throw ValidationException::withMessages(['picture' => $refused]);
        }

        return response()->json(self::authorProps($user));
    }

    /**
     * Remove the author's profile picture and its files.
     */
    public function destroyAuthorPicture(NewsletterAuthorPicture $pictures): JsonResponse
    {
        $user = $this->authorUser();
        $pictures->remove($user);

        return response()->json(self::authorProps($user));
    }

    /**
     * The signed-in user, who must have newsletters or the favorites page: the author details are of no use otherwise.
     */
    protected function authorUser(): User
    {
        $user = $this->currentUser();
        abort_unless(self::authorDetailsAvailable($user), 404);

        return $user;
    }

    /**
     * Whether the user can set author details: they are the byline of the newsletter and of the favorites page, so an
     * account needs a plan with either.
     */
    public static function authorDetailsAvailable(User $user): bool
    {
        return Newsletters::availableFor($user) || Entitlements::for($user)->has('favorites_page');
    }

    /**
     * What the Account menu shows of the author details.
     * @return array{author_name: string, author_linkedin: string, author_picture: string|null}
     */
    public static function authorProps(User $user): array
    {
        return [
            'author_name' => $user->author_name ?? '',
            'author_linkedin' => $user->author_linkedin ?? '',
            'author_picture' => NewsletterAuthorPicture::url($user),
        ];
    }

    /**
     * Save the account's time zone, which every digest time is read in.
     */
    public function updateTimezone(Request $request, AppSettings $settings): Response
    {
        $data = $request->validate([
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
        ], [
            'timezone.in' => 'Choose a time zone from the list.',
        ]);

        $settings->save(['timezone' => $data['timezone']]);

        return response()->noContent();
    }

    /**
     * Download a copy of the signed-in user's data as JSON, including the digests, the history of sent
     * digests, the subscription, the newsletter and the favorites page's settings. Secrets (the AI API key, the feed token, sign-in and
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
            'digests' => $user->digests()->get()->map(fn (Digest $digest) => [
                'name' => $digest->name,
                'frequency' => $digest->frequency,
                'weekday' => $digest->weekday,
                'hour' => $digest->hour,
                'tags' => $digest->tags,
                'ai_summary' => $digest->ai_summary,
                'enabled' => $digest->enabled,
            ])->all(),
            'digest_deliveries' => $user->digestDeliveries()->with('digest')->orderBy('period_start')->orderBy('id')->get()->map(fn (DigestDelivery $delivery) => [
                'digest' => $delivery->digest?->name,
                'period_start' => $delivery->period_start->toIso8601String(),
                'status' => $delivery->status,
                'item_count' => $delivery->item_count,
                'summary_included' => $delivery->summary_included,
                'sent_at' => $delivery->sent_at?->toIso8601String(),
            ])->all(),
            'subscription' => $this->subscription($user->subscription()->first()),
            'newsletter' => $this->newsletter($user),
            // Whether the page and its feed are public, the layout and the page's ID, null until the first save
            'favorites_page' => $user->favoritesPage === null ? null : [
                'id' => $user->favoritesPage->public_id,
                'is_public' => $user->favoritesPage->is_public,
                'feed_public' => $user->favoritesPage->feed_public,
                'layout' => $user->favoritesPage->layout,
            ],
        ];

        $name = Str::slug((string) config('app.name')) . '-export-' . now()->format('Y-m-d') . '.json';

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Delete the signed-in account and everything it owns (see AccountDeleter), once the account name was typed to
     * confirm. Other browsers of the account find no user on their next request and are signed out.
     */
    public function destroy(Request $request, AccountDeleter $deleter): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($request->input('confirm') !== $user->name) {
            throw ValidationException::withMessages(['confirm' => 'Type your account name to confirm.']);
        }
        try {
            $deleter->delete($user);
        } catch (BillingException $exception) {
            Log::warning('Account not deleted: its subscription could not be cancelled', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            throw ValidationException::withMessages(['subscription' => self::CANCEL_FAILED]);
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
     * The newsletter's name, ID, introduction, header image address and archive toggle, its design, editions with their links and
     * published state (without the rendered documents) and recipients with their source and consent times.
     * @return array<string, mixed>
     */
    protected function newsletter(User $user): array
    {
        $newsletter = $user->newsletter;

        return [
            'name' => $newsletter?->name,
            'id' => $newsletter?->public_id,
            'introduction' => $newsletter?->introduction,
            'header_image' => $newsletter === null ? null : NewsletterProfile::headerImageUrl($newsletter),
            'author_name' => $user->author_name,
            'author_linkedin' => $user->author_linkedin,
            'author_picture' => NewsletterAuthorPicture::url($user),
            'archive_public' => (bool) $newsletter?->archive_public,
            'archive_layout' => $newsletter->archive_layout ?? Newsletter::LAYOUT_LIST,
            'design' => NewsletterDesign::props($user),
            'editions' => $user->newsletterEditions()->with('items')->orderBy('number')->get()->map(fn (NewsletterEdition $edition) => [
                'number' => $edition->number,
                'status' => $edition->status,
                'subject' => $edition->subject,
                'free_text' => $edition->free_text,
                'secondary_text' => (string) $edition->secondary_text,
                'header_image' => NewsletterHeaderImage::sources($edition)['src'] ?? null,
                // A sent edition's design as it was sent (the template values before designs existed); a draft uses the newsletter's
                'design' => $edition->snapshot['design'] ?? $edition->snapshot['template'] ?? null,
                'sent_at' => $edition->sent_at?->toIso8601String(),
                // Whether a sent edition is in the public archive while that is on
                'published' => $edition->published,
                'links' => $edition->snapshot['items'] ?? $edition->items->map(fn (NewsletterItem $item) => [
                    'url' => $item->url,
                    'title' => $item->title,
                    'description' => $item->description,
                    'feed_name' => $item->feed_name,
                ])->all(),
            ])->all(),
            'recipients' => $user->newsletterRecipients()->orderBy('email')->get()->map(fn (NewsletterRecipient $recipient) => [
                'email' => $recipient->email,
                'status' => $recipient->status,
                'confirmed_at' => $recipient->confirmed_at?->toIso8601String(),
                'unsubscribed_at' => $recipient->unsubscribed_at?->toIso8601String(),
                'source' => $recipient->source,
                'consent_source' => $recipient->consent_source,
                'consented_at' => $recipient->consented_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * The subscription's plan, status and dates, without Paddle's IDs, or null.
     * @return array<string, string|null>|null
     */
    protected function subscription(?Subscription $subscription): ?array
    {
        if ($subscription === null) {
            return null;
        }

        return [
            'plan' => Billing::planLabel(Billing::planOfPrice($subscription->price_id) ?? 'pro'),
            'interval' => Billing::intervalOfPrice($subscription->price_id),
            'status' => $subscription->status,
            'current_period_ends_at' => $subscription->current_period_ends_at?->toIso8601String(),
            'scheduled_cancel_at' => $subscription->scheduled_cancel_at?->toIso8601String(),
            'created_at' => $subscription->created_at->toIso8601String(),
        ];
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
