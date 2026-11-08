<?php

namespace App\Limits;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * An action refused because it would exceed one of the user's quotas. The message names the limit.
 */
class QuotaExceeded extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $limit,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'limit' => $this->limit], 422);
    }
}
