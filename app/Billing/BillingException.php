<?php

namespace App\Billing;

use RuntimeException;

/**
 * A Paddle API call that failed: Paddle couldn't be reached, timed out or answered with an error.
 */
class BillingException extends RuntimeException
{
    public function __construct(
        string $message,
        // Paddle's error code, e.g. "customer_already_exists", or null when there was no error response
        public readonly ?string $paddleCode = null,
        public readonly ?int $status = null,
    ) {
        parent::__construct($message);
    }
}
