<?php

namespace App\Newsletter;

/**
 * Whether this installation offers newsletters.
 */
final class Newsletters
{
    /**
     * Only when the operator turned them on and account email can be sent.
     */
    public static function available(): bool
    {
        return (bool) config('newsletter.enabled') && (bool) config('mail.configured');
    }
}
