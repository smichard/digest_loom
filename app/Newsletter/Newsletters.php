<?php

namespace App\Newsletter;

use App\Billing\Entitlements;
use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Log;

/**
 * Whether this installation offers newsletters, and the address they are sent from.
 */
final class Newsletters
{
    /** The invalid NEWSLETTER_FROM_DOMAIN already warned about, so a long send logs it once */
    protected static ?string $warned = null;

    /** The invalid NEWSLETTER_PRIVACY_URL already warned about */
    protected static ?string $warnedPrivacyUrl = null;

    /**
     * Only when the operator turned them on and account email can be sent.
     */
    public static function available(): bool
    {
        return (bool) config('newsletter.enabled') && (bool) config('mail.configured');
    }

    /**
     * Whether the user has newsletters: the installation offers them and the user's plan includes them.
     */
    public static function availableFor(User $user): bool
    {
        return self::available() && Entitlements::for($user)->has('newsletter');
    }

    /**
     * NEWSLETTER_FROM_DOMAIN when it is a hostname with at least one dot. An invalid value logs a warning and counts
     * as unset, so a typo falls back to MAIL_FROM_ADDRESS instead of stopping every send.
     */
    public static function fromDomain(): ?string
    {
        $domain = strtolower(trim((string) config('newsletter.from_domain')));
        if ($domain === '') {
            return null;
        }
        if (str_contains($domain, '.') && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false) {
            return $domain;
        }

        if (self::$warned !== $domain) {
            self::$warned = $domain;
            Log::warning('NEWSLETTER_FROM_DOMAIN is not a hostname, newsletters are sent from MAIL_FROM_ADDRESS', ['domain' => mb_substr($domain, 0, 100)]);
        }

        return null;
    }

    /**
     * NEWSLETTER_PRIVACY_URL when it is an http(s) URL. Anything else logs a warning and counts as unset.
     */
    public static function privacyUrl(): ?string
    {
        $url = trim((string) config('newsletter.privacy_url'));
        if ($url === '') {
            return null;
        }
        if (filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        if (self::$warnedPrivacyUrl !== $url) {
            self::$warnedPrivacyUrl = $url;
            Log::warning('NEWSLETTER_PRIVACY_URL is not an http(s) URL, the sign-up form shows no privacy link', ['url' => mb_substr($url, 0, 100)]);
        }

        return null;
    }

    /**
     * Editions and confirmation mails come from `<public_id>@<NEWSLETTER_FROM_DOMAIN>`, or from MAIL_FROM_ADDRESS without
     * that domain, with the newsletter name as sender name in both cases.
     */
    public static function sender(Newsletter $newsletter): Address
    {
        $domain = self::fromDomain();
        $address = $domain !== null ? "{$newsletter->public_id}@{$domain}" : (string) config('mail.from.address');

        return new Address($address, $newsletter->name);
    }
}
