<?php

namespace App\Mcp;

use App\Limits\QuotaExceeded;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * A tool's refusal: an error result whose text starts with a stable code and whose structured content carries it too,
 * so a client or a model can act on it.
 */
class Failure
{
    public const string PLAN_UPGRADE_REQUIRED = 'PLAN_UPGRADE_REQUIRED';
    public const string LIMIT_REACHED = 'LIMIT_REACHED';
    public const string NOT_FOUND = 'NOT_FOUND';
    public const string NOT_STARRED = 'NOT_STARRED';

    public static function response(string $code, string $message): ResponseFactory
    {
        return Response::make(Response::error("{$code}: {$message}"))
            ->withStructuredContent(['error' => ['code' => $code, 'message' => $message]]);
    }

    /**
     * The code for a refused quota: a plan without the feature, or a limit that is used up. The message is the one the
     * web interface shows, which already names the plan.
     */
    public static function code(QuotaExceeded $exception): string
    {
        return $exception->limit === 'plan' ? self::PLAN_UPGRADE_REQUIRED : self::LIMIT_REACHED;
    }

    public static function fromQuota(QuotaExceeded $exception): ResponseFactory
    {
        return self::response(self::code($exception), $exception->getMessage());
    }
}
