<?php

namespace App\Digest;

/**
 * Whether this installation offers email digests.
 */
final class Digests
{
    /**
     * Only when the operator turned them on and account email can be sent.
     */
    public static function available(): bool
    {
        return (bool) config('digest.enabled') && (bool) config('mail.configured');
    }
}
