<?php

namespace App\Auth;

/**
 * Which ways of signing in are configured. With none, the installation stays closed.
 */
class LoginMethods
{
    public static function localEnabled(): bool
    {
        return config('rss_auth.username') !== '' && (config('rss_auth.password') !== '' || config('rss_auth.password_hash') !== '');
    }

    public static function oidcEnabled(): bool
    {
        return OidcClient::isConfigured();
    }

    /**
     * Email sign-in needs a mailer as well, since the links go out by email.
     */
    public static function emailEnabled(): bool
    {
        return (bool) config('rss_auth.email.enabled') && (bool) config('mail.configured');
    }

    public static function any(): bool
    {
        return self::localEnabled() || self::oidcEnabled() || self::emailEnabled();
    }
}
