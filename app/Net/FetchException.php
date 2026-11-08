<?php

namespace App\Net;

use RuntimeException;
use Throwable;

/**
 * A failed outbound request. getMessage() is the user-facing category text;
 * the detail (URL, address, system error) is only meant for the log.
 */
class FetchException extends RuntimeException
{
    public function __construct(
        public readonly FetchFailure $failure,
        public readonly string $detail = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($failure->message(), 0, $previous);
    }
}
