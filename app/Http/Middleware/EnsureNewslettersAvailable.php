<?php

namespace App\Http\Middleware;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\User;
use App\Newsletter\Newsletters;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The newsletter's pages and endpoints answer 404 while the installation offers no newsletters. With "plan", the
 * signed-in user's plan must include them too: a JSON request is refused like a quota, a page shows the upgrade note.
 * Their data stays.
 */
class EnsureNewslettersAvailable
{
    public function handle(Request $request, Closure $next, ?string $plan = null): Response
    {
        abort_unless(Newsletters::available(), 404);

        $user = $request->user();
        if ($plan !== null && $user instanceof User && !Entitlements::for($user)->has('newsletter')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => Plan::newsletterMessage(), 'limit' => 'plan'], 422);
            }

            return Inertia::render('PlanRequired', ['message' => Plan::newsletterMessage()])->toResponse($request);
        }

        return $next($request);
    }
}
