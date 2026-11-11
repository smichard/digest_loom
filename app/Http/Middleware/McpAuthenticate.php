<?php

namespace App\Http\Middleware;

use App\Mcp\Tokens;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs in the owner of the MCP token in the Authorization header for this request, with no session. Answers 404 when
 * the operator switched MCP off, before the token is looked at, 401 for a missing or unknown token (limited per client
 * IP) and 403 when the user switched their MCP access off or the account is suspended.
 */
class McpAuthenticate
{
    public function __construct(
        protected Tokens $tokens,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('mcp.enabled'), 404);

        $presented = $request->bearerToken();
        $token = is_string($presented) && $presented !== '' ? $this->tokens->find($presented) : null;
        if (!$token) {
            // Wrong tokens are limited per client IP, which caps guessing. A valid token is never held back by other
            // people's failures, such as behind a proxy that hides the real addresses.
            $failures = 'mcp-auth:' . $request->ip();
            $limit = (int) config('limits.rate.mcp');
            if ($limit > 0 && RateLimiter::tooManyAttempts($failures, $limit)) {
                return self::error(429, 'Slow down: too many failed attempts. Try again in ' . RateLimiter::availableIn($failures) . ' seconds.', ['Retry-After' => RateLimiter::availableIn($failures)]);
            }
            RateLimiter::hit($failures, 60);

            return self::error(401, 'Missing or invalid MCP token. Copy it from Settings → AI.', ['WWW-Authenticate' => 'Bearer realm="mcp", error="invalid_token"']);
        }

        $user = $token->user;
        if ($user->isSuspended()) {
            return self::error(403, User::SUSPENDED_MESSAGE);
        }
        if (!$token->enabled) {
            return self::error(403, 'MCP access is switched off for this account. Switch it on in Settings → AI.');
        }

        // At most one write a minute, not one per request
        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    /**
     * @param array<string, mixed> $headers
     */
    public static function error(int $status, string $message, array $headers = []): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32001, 'message' => $message]], $status, $headers);
    }
}
