<?php

namespace App\Net;

/**
 * Why an outbound request failed, in words that are safe to show to users.
 */
enum FetchFailure
{
    case NotAllowed;
    case ConnectFailed;
    case Timeout;
    case TooLarge;
    case TooManyRedirects;
    case HttpStatus;

    public function message(?int $status = null): string
    {
        return match ($this) {
            self::NotAllowed => 'Address not allowed',
            self::ConnectFailed => 'Could not connect',
            self::Timeout => 'Timed out',
            self::TooLarge => 'Response too large',
            self::TooManyRedirects => 'Too many redirects',
            self::HttpStatus => "HTTP {$status}",
        };
    }
}
