<?php

namespace App\Auth;

/**
 * Email addresses as accounts, tokens and allowlists compare them: trimmed and lower-cased, without
 * provider-specific rules such as ignoring dots in Gmail addresses.
 */
final class EmailAddress
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
