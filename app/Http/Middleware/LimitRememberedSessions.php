<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A remember cookie is only honoured for some days after the user's last sign-in: OIDC_SESSION_DAYS after the last
 * OIDC login. Accounts that signed in by email link, a method that no longer exists, keep their cookie for 30 days after
 * their last sign-in. After that they sign in again, so the allowlist is checked again. The local account has no such limit.
 */
class LimitRememberedSessions
{
    protected const int LEGACY_EMAIL_SESSION_DAYS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $days = $user instanceof User && Auth::viaRemember() ? $this->sessionDays($user) : null;
        if ($user instanceof User && $days !== null && (!$user->last_login_at || $user->last_login_at->lt(now()->subDays($days)))) {
            Auth::logout();
            $request->session()->invalidate();
            return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->guest(url('login'));
        }

        return $next($request);
    }

    /**
     * How long a remember cookie of the user's provider is honoured, or null without a limit.
     */
    protected function sessionDays(User $user): ?int
    {
        return match ($user->auth_provider) {
            User::OIDC => (int) config('rss_auth.oidc.session_days'),
            User::EMAIL => self::LEGACY_EMAIL_SESSION_DAYS,
            default => null,
        };
    }
}
