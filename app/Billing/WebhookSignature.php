<?php

namespace App\Billing;

/**
 * Checks Paddle's webhook signature: "Paddle-Signature: ts=…;h1=…", an HMAC-SHA256 of "{ts}:{raw body}" with the
 * notification destination's secret key. Several h1 values are accepted, as Paddle sends while a secret is rotated.
 */
final class WebhookSignature
{
    public const int MAX_AGE_SECONDS = 300;

    public static function valid(?string $header, string $body, string $secret, ?int $now = null): bool
    {
        if ($header === null || $secret === '') {
            return false;
        }

        $timestamp = null;
        $hashes = [];
        foreach (explode(';', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 'ts' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'h1' && $value !== '') {
                $hashes[] = $value;
            }
        }
        if ($timestamp === null || abs(($now ?? time()) - $timestamp) > self::MAX_AGE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . ':' . $body, $secret);
        foreach ($hashes as $hash) {
            if (hash_equals($expected, $hash)) {
                return true;
            }
        }

        return false;
    }
}
