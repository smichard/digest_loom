<?php

namespace App\Mcp;

use App\Billing\Entitlements;
use App\Models\User;

/**
 * What the AI menu shows about MCP: null when the operator switched MCP off, else the endpoint, the user's switch and
 * their token. The full token is only in the values of the visit that creates it; after that there is the hint.
 */
class McpMenu
{
    public function __construct(
        protected Tokens $tokens,
    ) {
    }

    /**
     * Creates the user's token on the first visit.
     * @return array<string, mixed>|null
     */
    public function for(User $user): ?array
    {
        if (!config('mcp.enabled')) {
            return null;
        }

        $created = $this->tokens->createFor($user);
        $token = $user->mcpToken()->firstOrFail();
        $plan = Entitlements::for($user);

        return [
            'url' => url('mcp'),
            'enabled' => $token->enabled,
            // Only after creation; null from the next visit on
            'token' => $created,
            'hint' => $token->hint,
            'issued_at' => $token->issued_at->toIso8601String(),
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'rate_per_minute' => (int) config('limits.rate.mcp'),
            'plan' => ['sharing' => $plan->has('sharing'), 'digest' => $plan->has('digest')],
        ];
    }
}
