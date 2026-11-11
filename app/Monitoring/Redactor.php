<?php

namespace App\Monitoring;

use Illuminate\Support\Facades\Auth;
use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\UserDataBag;

/**
 * Removes secrets and personal data from everything sent to the error tracker. A new route with a token in its
 * path or query must be added here.
 */
class Redactor
{
    public const string REDACTED = '[redacted]';

    // Query parameters that carry a secret: the feed token, link signatures, Paddle's transaction and the OIDC code
    protected const array QUERY_PARAMETERS = ['token', 'signature', '_ptxn', 'code'];

    // Paths whose last segment is a sign-in or confirmation token
    protected const array TOKEN_PATHS = ['/auth/email/', '/settings/account/email/'];

    protected const array HEADERS = ['authorization', 'cookie', 'set-cookie', 'x-api-key', 'paddle-signature'];

    /**
     * The text with tokens in URLs and paths, MCP tokens and email addresses replaced.
     */
    public static function scrub(string $text): string
    {
        $parameters = implode('|', array_map(fn (string $name) => preg_quote($name, '/'), self::QUERY_PARAMETERS));
        $text = preg_replace('/([?&](?:' . $parameters . ')=)[^&#\s"\']*/i', '$1' . self::REDACTED, $text) ?? $text;

        foreach (self::TOKEN_PATHS as $path) {
            $text = preg_replace('#(' . preg_quote($path, '#') . ')[^/?&\#\s"\']+#', '$1' . self::REDACTED, $text) ?? $text;
        }

        $text = preg_replace('/mcp_dl_[A-Za-z0-9_-]+/', self::REDACTED, $text) ?? $text;

        return preg_replace('/[^\s@<>"\'(),;:\/]+@[^\s@<>"\'(),;:\/]+\.[a-z]{2,}/i', self::REDACTED, $text) ?? $text;
    }

    /**
     * The headers with secret ones replaced and the others scrubbed.
     * @param array<string, mixed> $headers
     * @return array<string, mixed>
     */
    public static function scrubHeaders(array $headers): array
    {
        foreach ($headers as $name => $value) {
            $headers[$name] = in_array(strtolower((string) $name), self::HEADERS, true) ? self::REDACTED : self::scrubValue($value);
        }

        return $headers;
    }

    /**
     * Every string in the value scrubbed, arrays recursively.
     */
    public static function scrubValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::scrub($value);
        }
        if (is_array($value)) {
            return array_map(self::scrubValue(...), $value);
        }

        return $value;
    }

    /**
     * Sentry's before_send: request, messages, extra data, tags and contexts scrubbed, no body, cookies or function arguments,
     * and the user only by account ID.
     */
    public static function beforeSend(Event $event, ?EventHint $hint = null): Event
    {
        $request = $event->getRequest();
        if ($request !== []) {
            unset($request['data'], $request['cookies'], $request['env']);
            if (isset($request['headers']) && is_array($request['headers'])) {
                $request['headers'] = self::scrubHeaders($request['headers']);
            }
            foreach (['url', 'query_string'] as $key) {
                if (isset($request[$key]) && is_string($request[$key])) {
                    // The query string alone has no leading "?", which the pattern needs
                    $request[$key] = $key === 'query_string' ? substr(self::scrub('?' . $request[$key]), 1) : self::scrub($request[$key]);
                }
            }
            $event->setRequest($request);
        }

        foreach ($event->getExceptions() as $exception) {
            $exception->setValue(self::scrub($exception->getValue()));
            // Function arguments in the stack trace can be anything: requests, tokens, users
            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setVars([]);
            }
        }
        if ($event->getMessage() !== null) {
            $event->setMessage(self::scrub($event->getMessage()), self::scrubValue($event->getMessageParams()), $event->getMessageFormatted() !== null ? self::scrub($event->getMessageFormatted()) : null);
        }
        if ($event->getTransaction() !== null) {
            $event->setTransaction(self::scrub($event->getTransaction()));
        }
        $event->setExtra(self::scrubValue($event->getExtra()));
        $event->setTags(self::scrubValue($event->getTags()));
        // The trace context carries the request URL as well
        foreach ($event->getContexts() as $name => $context) {
            $event->setContext((string) $name, self::scrubValue($context));
        }

        $userId = Auth::hasUser() ? Auth::id() : null;
        $event->setUser($userId !== null ? UserDataBag::createFromUserIdentifier((string) $userId) : null);

        return $event;
    }

    /**
     * Sentry's before_breadcrumb: the message and data of every breadcrumb (logs, queries, requests) scrubbed.
     */
    public static function beforeBreadcrumb(Breadcrumb $breadcrumb): Breadcrumb
    {
        if ($breadcrumb->getMessage() !== null) {
            $breadcrumb = $breadcrumb->withMessage(self::scrub($breadcrumb->getMessage()));
        }
        foreach ($breadcrumb->getMetadata() as $name => $value) {
            $breadcrumb = $breadcrumb->withMetadata((string) $name, self::scrubValue($value));
        }

        return $breadcrumb;
    }
}
