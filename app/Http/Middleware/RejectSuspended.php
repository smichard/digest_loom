<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of a suspended account on its next request, also one signed in by remember cookie: pages go to
 * the login page with the reason, JSON gets a 401.
 */
class RejectSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user instanceof User && $user->isSuspended()) {
            // Also queues the removal of the remember cookie
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json(['message' => User::SUSPENDED_MESSAGE], 401);
            }
            $request->session()->flash('login_error', User::SUSPENDED_MESSAGE);

            return redirect()->to(url('login'));
        }

        return $next($request);
    }
}
