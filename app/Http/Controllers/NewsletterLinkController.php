<?php

namespace App\Http\Controllers;

use App\Mail\MailUrl;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The links in newsletter mails, used by recipients without a session: the confirmation of a new subscription and
 * the unsubscribe link of every edition. Opening a link changes nothing; only the page's button (or a mail client's
 * one-click POST) does.
 */
class NewsletterLinkController extends Controller
{
    public const string INVALID = 'This link is invalid.';
    public const string EXPIRED = 'This link has expired or was already used. Ask the sender for a new one.';
    public const string CONFIRMED = 'Your subscription is confirmed. You will receive the next editions of this newsletter.';
    public const string UNSUBSCRIBED = "You're unsubscribed and won't receive this newsletter any more.";

    /**
     * The unsubscribe link of one recipient, on APP_URL and signed without expiry.
     */
    public static function unsubscribeUrl(NewsletterRecipient $recipient): string
    {
        return MailUrl::to(URL::signedRoute('newsletter.unsubscribe', ['recipient' => $recipient->id], absolute: false));
    }

    public function showConfirm(string $token): Response
    {
        $recipient = $this->pending($token);

        return Inertia::render('EmailLink', [
            'purpose' => 'newsletter_confirm',
            'email' => $recipient?->email,
            'action' => $recipient !== null ? 'newsletter/confirm/' . $token : null,
            'error' => $recipient !== null ? null : self::EXPIRED,
        ]);
    }

    /**
     * Confirm, single-use: the update only matches while the token is unused and unexpired. An address that
     * unsubscribed earlier and asked again on the public page has such a token too; confirming lifts its suppression.
     */
    public function confirm(string $token): JsonResponse
    {
        $recipient = $this->pending($token);
        $confirmed = $recipient === null ? 0 : DB::transaction(function () use ($recipient, $token): int {
            $updated = NewsletterRecipient::query()
                ->where('token_hash', hash('sha256', $token))
                ->where('token_expires_at', '>', now())
                ->whereIn('status', [NewsletterRecipient::PENDING, NewsletterRecipient::UNSUBSCRIBED])
                ->update(['status' => NewsletterRecipient::CONFIRMED, 'confirmed_at' => now(), 'unsubscribed_at' => null, 'token_hash' => null, 'token_expires_at' => null]);
            if ($updated === 1) {
                NewsletterSuppression::query()->where('user_id', $recipient->user_id)->where('email_hash', NewsletterSuppression::hash($recipient->email))->delete();
            }

            return $updated;
        });

        return $confirmed === 1
            ? response()->json(['message' => self::CONFIRMED])
            : response()->json(['message' => self::EXPIRED], 410);
    }

    public function showUnsubscribe(Request $request, int $recipient): Response
    {
        $valid = $this->recipient($request, $recipient) !== null;

        return Inertia::render('EmailLink', [
            'purpose' => 'newsletter_unsubscribe',
            'action' => $valid ? 'newsletter/unsubscribe/' . $recipient . '?' . $request->getQueryString() : null,
            'error' => $valid ? null : self::INVALID,
        ]);
    }

    /**
     * Unsubscribe: the page's button, or a mail client's one-click POST (RFC 8058). Exempt from the CSRF check,
     * since a mail client has no token; the signature takes its place. The address stays suppressed for this
     * user's newsletter, also when the recipient is removed later.
     */
    public function unsubscribe(Request $request, int $recipient): JsonResponse
    {
        $found = $this->recipient($request, $recipient);
        if ($found === null) {
            return response()->json(['message' => self::INVALID], 403);
        }

        DB::transaction(function () use ($found): void {
            if ($found->status !== NewsletterRecipient::UNSUBSCRIBED) {
                $found->update(['status' => NewsletterRecipient::UNSUBSCRIBED, 'unsubscribed_at' => now(), 'token_hash' => null, 'token_expires_at' => null]);
            }
            NewsletterSuppression::query()->insertOrIgnore([
                'user_id' => $found->user_id,
                'email_hash' => NewsletterSuppression::hash($found->email),
                'created_at' => now(),
            ]);
        });

        return response()->json(['message' => self::UNSUBSCRIBED]);
    }

    protected function pending(string $token): ?NewsletterRecipient
    {
        return NewsletterRecipient::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('token_expires_at', '>', now())
            ->where('status', '!=', NewsletterRecipient::CONFIRMED)
            ->first();
    }

    protected function recipient(Request $request, int $id): ?NewsletterRecipient
    {
        return $request->hasValidRelativeSignature() ? NewsletterRecipient::query()->find($id) : null;
    }
}
