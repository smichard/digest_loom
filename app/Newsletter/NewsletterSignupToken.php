<?php

namespace App\Newsletter;

use App\Models\Newsletter;

/**
 * The hidden field of the public sign-up form: when the form was served, signed and bound to the newsletter's ID. The
 * pages have no session, so this is what lets the server refuse a form that is posted within MIN_SECONDS of being served,
 * or a day after it, or that was made for another newsletter.
 */
final class NewsletterSignupToken
{
    public const int MIN_SECONDS = 3;
    public const int MAX_SECONDS = 86400;

    public const string OK = 'ok';
    /** Posted too soon after it was served */
    public const string TOO_FAST = 'too_fast';
    public const string EXPIRED = 'expired';
    /** Missing, malformed, tampered with or made for another newsletter */
    public const string INVALID = 'invalid';

    public static function make(Newsletter $newsletter): string
    {
        $time = now()->getTimestamp();

        return $time . '.' . self::signature($newsletter, $time);
    }

    public static function check(Newsletter $newsletter, mixed $token): string
    {
        if (!is_string($token) || preg_match('/^(\d{1,12})\.([0-9a-f]{64})$/', $token, $parts) !== 1) {
            return self::INVALID;
        }
        $time = (int) $parts[1];
        if (!hash_equals(self::signature($newsletter, $time), $parts[2])) {
            return self::INVALID;
        }
        $age = now()->getTimestamp() - $time;

        return match (true) {
            $age < self::MIN_SECONDS => self::TOO_FAST,
            $age > self::MAX_SECONDS => self::EXPIRED,
            default => self::OK,
        };
    }

    protected static function signature(Newsletter $newsletter, int $time): string
    {
        return hash_hmac('sha256', 'newsletter-signup|' . $newsletter->public_id . '|' . $time, (string) config('app.key'));
    }
}
