<?php

namespace App\Monitoring\Health;

/**
 * The outcome of one health check. The message and value never contain personal data or configuration values.
 */
class CheckResult
{
    public const string OK = 'ok';
    public const string DEGRADED = 'degraded';
    public const string FAILING = 'failing';

    // From best to worst
    public const array STATUSES = [self::OK, self::DEGRADED, self::FAILING];

    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly int|float|string|null $value = null,
    ) {
    }

    /**
     * @return array{status: string, message: string, value: int|float|string|null}
     */
    public function toArray(): array
    {
        return ['status' => $this->status, 'message' => $this->message, 'value' => $this->value];
    }
}
