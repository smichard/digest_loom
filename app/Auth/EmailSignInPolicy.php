<?php

namespace App\Auth;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Who may sign in by email link: everyone with AUTH_EMAIL_ALLOW_ALL=true, otherwise the addresses and @domain
 * entries of AUTH_EMAIL_ALLOWED. Asked on every link request and every link use.
 */
final class EmailSignInPolicy
{
    public static function admits(string $email): bool
    {
        if (config('rss_auth.email.allow_all')) {
            return true;
        }

        $allowed = array_values(array_filter(
            array_map(EmailAddress::normalize(...), explode(',', (string) config('rss_auth.email.allowed'))),
            fn (string $entry) => $entry !== '',
        ));
        if ($allowed === []) {
            Log::warning('Email sign-in admits nobody yet. Set AUTH_EMAIL_ALLOWED or AUTH_EMAIL_ALLOW_ALL=true.');
            return false;
        }

        $email = EmailAddress::normalize($email);
        return in_array($email, $allowed, true) || in_array('@' . Str::afterLast($email, '@'), $allowed, true);
    }
}
