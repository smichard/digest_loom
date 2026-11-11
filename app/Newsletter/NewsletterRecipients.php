<?php

namespace App\Newsletter;

use App\Auth\EmailAddress;
use App\Http\Controllers\NewsletterArchiveController;
use App\Mail\MailUrl;
use App\Mail\NewsletterConfirmationMail;
use App\Models\Newsletter as NewsletterModel;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/**
 * Adding and inviting a user's newsletter recipients: double opt-in by a confirmation mail, the suppression of
 * addresses that unsubscribed, and the recipient and invitation limits.
 */
class NewsletterRecipients
{
    public const int TOKEN_DAYS = 7;
    public const int RESEND_HOURS = 24;

    public const string INVITED = 'invited';
    public const string INVALID = 'invalid';
    public const string LISTED = 'listed';
    public const string SUPPRESSED = 'suppressed';
    public const string INVITE_LIMIT = 'invite_limit';
    public const string RECIPIENT_LIMIT = 'recipient_limit';
    /** What a visitor's sign-up answers for every address that isn't refused, whatever state the address was in */
    public const string SIGNED_UP = 'signed_up';

    /**
     * Add the addresses of the input, one per line or separated by commas or semicolons, in order.
     * @return array<int, array{email: string, result: string, message: string}>
     */
    public function add(User $user, string $input): array
    {
        $results = [];
        $seen = [];
        foreach (preg_split('/[\r\n,;]+/', $input) ?: [] as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            $email = EmailAddress::normalize($entry);
            if (isset($seen[$email])) {
                continue;
            }
            $seen[$email] = true;
            $results[] = ['email' => $entry, ...$this->addOne($user, $email)];
        }

        return $results;
    }

    /**
     * @return array{result: string, message: string}
     */
    protected function addOne(User $user, string $email): array
    {
        if (mb_strlen($email) > 254 || Validator::make(['email' => $email], ['email' => 'email:rfc'])->fails()) {
            return ['result' => self::INVALID, 'message' => 'Not a valid email address.'];
        }

        $existing = $user->newsletterRecipients()->where('email', $email)->first();
        if ($existing !== null) {
            return $existing->status === NewsletterRecipient::UNSUBSCRIBED
                ? ['result' => self::SUPPRESSED, 'message' => 'Unsubscribed. This address can\'t be invited again.']
                : ['result' => self::LISTED, 'message' => 'Already listed.'];
        }

        if ($user->newsletterSuppressions()->where('email_hash', NewsletterSuppression::hash($email))->exists()) {
            $this->insert($user, ['email' => $email, 'status' => NewsletterRecipient::UNSUBSCRIBED, 'unsubscribed_at' => now()]);
            return ['result' => self::SUPPRESSED, 'message' => 'Unsubscribed. This address can\'t be invited again.'];
        }

        $max = (int) config('newsletter.max_recipients');
        if ($max > 0 && $this->counted($user) >= $max) {
            return ['result' => self::RECIPIENT_LIMIT, 'message' => "Your newsletter can have at most {$max} recipients."];
        }
        if (!$this->useInvitation($user)) {
            return ['result' => self::INVITE_LIMIT, 'message' => self::inviteLimitMessage()];
        }

        $recipient = $this->insert($user, ['email' => $email, 'status' => NewsletterRecipient::PENDING]);
        if ($recipient === null) {
            return ['result' => self::LISTED, 'message' => 'Already listed.'];
        }
        $this->invite($user, $recipient);

        return ['result' => self::INVITED, 'message' => 'Confirmation mail sent.'];
    }

    /**
     * A visitor's sign-up on the newsletter's public page. It shares validation, limits and the confirmation mail with
     * add(), but answers SIGNED_UP for a new, pending, confirmed and unsubscribed address alike, mails an address at most
     * once per RESEND_HOURS, and records where it came from. An unsubscribed address gets the mail too and stays
     * suppressed until it confirms.
     * @param string $source 'overview' or 'edition_<n>'
     * @return string SIGNED_UP, INVALID, RECIPIENT_LIMIT or INVITE_LIMIT
     */
    public function signUp(NewsletterModel $newsletter, string $input, string $source): string
    {
        $user = $newsletter->user;
        $email = EmailAddress::normalize(trim($input));
        if ($email === '' || mb_strlen($email) > 254 || Validator::make(['email' => $email], ['email' => 'email:rfc'])->fails()) {
            return self::INVALID;
        }

        $recipient = $user->newsletterRecipients()->where('email', $email)->first();
        if ($recipient?->status === NewsletterRecipient::CONFIRMED) {
            return self::SIGNED_UP;
        }
        if ($recipient !== null) {
            $next = self::nextResendAt($recipient);
            if ($next !== null && $next->isFuture()) {
                return self::SIGNED_UP;
            }
        }

        if ($recipient?->status !== NewsletterRecipient::PENDING) {
            $max = (int) config('newsletter.max_recipients');
            if ($max > 0 && $this->counted($user) >= $max) {
                return self::RECIPIENT_LIMIT;
            }
        }
        if (!$this->useInvitation($user)) {
            return self::INVITE_LIMIT;
        }

        $consent = ['source' => 'signup', 'consent_source' => $source, 'consented_at' => now()];
        if ($recipient !== null) {
            // A pending address keeps the record of how it came; an unsubscribed one is asking again itself
            if ($recipient->status === NewsletterRecipient::UNSUBSCRIBED) {
                $recipient->update($consent);
            }
        } else {
            $suppressed = $user->newsletterSuppressions()->where('email_hash', NewsletterSuppression::hash($email))->exists();
            $recipient = $this->insert($user, ['email' => $email, 'status' => $suppressed ? NewsletterRecipient::UNSUBSCRIBED : NewsletterRecipient::PENDING, 'unsubscribed_at' => $suppressed ? now() : null] + $consent);
            if ($recipient === null) {
                return self::SIGNED_UP;
            }
        }
        $this->invite($user, $recipient, $source === 'overview' ? self::pageUrl($newsletter) : self::pageUrl($newsletter, (int) substr($source, strlen('edition_'))));

        return self::SIGNED_UP;
    }

    protected static function pageUrl(NewsletterModel $newsletter, ?int $edition = null): string
    {
        return NewsletterArchiveController::url($newsletter, $edition);
    }

    /**
     * Send a pending recipient a new confirmation link, at most once per RESEND_HOURS.
     * @return string|null Why it was refused, or null when it was sent
     */
    public function resend(User $user, NewsletterRecipient $recipient): ?string
    {
        if ($recipient->status !== NewsletterRecipient::PENDING) {
            return 'Only a pending recipient can get the confirmation again.';
        }
        $next = self::nextResendAt($recipient);
        if ($next !== null && $next->isFuture()) {
            return 'You can resend the confirmation at ' . $next->toDayDateTimeString() . ' (UTC).';
        }
        if (!$this->useInvitation($user)) {
            return self::inviteLimitMessage();
        }
        $this->invite($user, $recipient);

        return null;
    }

    public static function nextResendAt(NewsletterRecipient $recipient): ?Carbon
    {
        return $recipient->last_invited_at?->copy()->addHours(self::RESEND_HOURS);
    }

    public static function inviteLimitMessage(): string
    {
        return 'You can send at most ' . (int) config('newsletter.invites_per_day') . ' confirmation mails per day.';
    }

    /**
     * Issue a new token, replacing an earlier one, and queue the confirmation mail.
     */
    protected function invite(User $user, NewsletterRecipient $recipient, ?string $signupPage = null): void
    {
        $token = bin2hex(random_bytes(32));
        $recipient->update([
            'token_hash' => hash('sha256', $token),
            'token_expires_at' => now()->addDays(self::TOKEN_DAYS),
            'last_invited_at' => now(),
        ]);

        $newsletter = $user->newsletter;
        $title = Newsletter::name($user);
        $from = $newsletter !== null ? Newsletters::sender($newsletter) : null;
        Mail::to($recipient->email)->send(new NewsletterConfirmationMail($user->name, $title, MailUrl::to('newsletter/confirm/' . $token), self::TOKEN_DAYS, $from, $signupPage));
    }

    /**
     * Count one confirmation mail against the user's daily limit; false when it is used up.
     */
    protected function useInvitation(User $user): bool
    {
        $limit = (int) config('newsletter.invites_per_day');
        if ($limit <= 0) {
            return true;
        }
        $key = 'newsletter-invite:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return false;
        }
        RateLimiter::hit($key, 86400);

        return true;
    }

    /**
     * Pending and confirmed recipients count against the limit.
     */
    protected function counted(User $user): int
    {
        return $user->newsletterRecipients()->whereIn('status', [NewsletterRecipient::PENDING, NewsletterRecipient::CONFIRMED])->count();
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function insert(User $user, array $values): ?NewsletterRecipient
    {
        try {
            // Its own transaction, a savepoint inside another, so PostgreSQL can go on after the unique violation
            return DB::transaction(fn () => $user->newsletterRecipients()->create($values));
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
