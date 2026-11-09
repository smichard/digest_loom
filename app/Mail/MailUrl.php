<?php

namespace App\Mail;

use LogicException;

/**
 * Absolute links for email, always on APP_URL. The request host is not used: forwarded headers are trusted from
 * private ranges, so a forged Host or X-Forwarded-Host could otherwise send a sign-in token to a foreign site.
 */
final class MailUrl
{
    /**
     * The URL of the given path on APP_URL, which may itself contain a sub-path.
     */
    public static function to(string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');
        if ($base === '') {
            throw new LogicException('Set APP_URL before sending email with links.');
        }

        return $base . '/' . ltrim($path, '/');
    }
}
