<?php

namespace App\Mcp;

use App\Models\McpToken;
use App\Models\User;

/**
 * Creates, regenerates and finds MCP tokens. A token is "mcp_dl_" and 32 random bytes in base64url.
 */
class Tokens
{
    public const string PREFIX = 'mcp_dl_';

    /**
     * Give the user a token unless there is one. Returns the full token only when it was created now.
     */
    public function createFor(User $user): ?string
    {
        if ($user->mcpToken()->exists()) {
            return null;
        }

        return $this->issue($user, true);
    }

    /**
     * Replace the user's token, which stops the old one at once. The user's on/off switch stays as it is.
     */
    public function regenerate(User $user): string
    {
        return $this->issue($user, $user->mcpToken?->enabled ?? true);
    }

    /**
     * The token row for a presented token, found by its hash. The equality check afterwards keeps the comparison
     * constant-time.
     */
    public function find(string $presented): ?McpToken
    {
        if (!str_starts_with($presented, self::PREFIX)) {
            return null;
        }

        $hash = self::hash($presented);
        $token = McpToken::query()->where('token_hash', $hash)->first();

        return $token && hash_equals($token->token_hash, $hash) ? $token : null;
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    protected function issue(User $user, bool $enabled): string
    {
        $token = self::PREFIX . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        $user->mcpToken()->updateOrCreate([], [
            'token_hash' => self::hash($token),
            'hint' => substr($token, -4),
            'enabled' => $enabled,
            'issued_at' => now(),
            'last_used_at' => null,
        ]);

        return $token;
    }
}
