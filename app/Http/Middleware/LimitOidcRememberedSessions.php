<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A remember cookie of an OIDC user is only honoured for OIDC_SESSION_DAYS after their last OIDC login.
 * After that they go through the provider again, so the allowlist is checked again.
 */
class LimitOidcRememberedSessions
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user instanceof User && Auth::viaRemember() && $user->auth_provider === User::OIDC) {
            $days = (int) config('rss_auth.oidc.session_days');
            if (!$user->last_login_at || $user->last_login_at->lt(now()->subDays($days))) {
                Auth::logout();
                $request->session()->invalidate();
                return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->guest(url('login'));
            }
        }

        return $next($request);
    }
}
