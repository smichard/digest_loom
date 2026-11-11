<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Per-User Quotas
    |--------------------------------------------------------------------------
    |
    | The most feeds, starred posts and share list entries one user can have,
    | and the AI generations (including retries) per user within 24 hours.
    | 0 means unlimited. Lowering a limit never deletes anything already saved.
    |
    */

    'feeds' => (int) env('LIMIT_FEEDS_PER_USER', 300),
    'starred' => (int) env('LIMIT_STARRED_PER_USER', 5000),
    'shared' => (int) env('LIMIT_SHARED_PER_USER', 500),
    'ai_generations_per_day' => (int) env('LIMIT_AI_GENERATIONS_PER_DAY', 100),

    /*
    |--------------------------------------------------------------------------
    | Request Rate Limits
    |--------------------------------------------------------------------------
    |
    | Requests per minute: page and read requests and changing requests per
    | signed-in user (per client IP without a session), and /favorites
    | requests per feed token and IP.
    |
    */

    'rate' => [
        'read' => (int) env('RATE_LIMIT_READ', 300),
        'write' => (int) env('RATE_LIMIT_WRITE', 60),
        'feed' => (int) env('RATE_LIMIT_FEED', 60),
        // Per MCP token
        'mcp' => (int) env('MCP_RATE_PER_MINUTE', 60),
    ],

];
