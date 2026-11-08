<?php

namespace App\Auth;

use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * A failed OIDC sign-in. getMessage() is safe to show; the detail is logged.
 */
class OidcException extends RuntimeException
{
    public function __construct(string $message, public readonly string $detail = '')
    {
        parent::__construct($message);
        Log::warning('OIDC sign-in failed', ['detail' => $detail]);
    }
}
