<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin console and its endpoints answer 404 to everyone but administrators, so their existence isn't revealed.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user() !== null && Gate::forUser($request->user())->allows('admin'), 404);

        return $next($request);
    }
}
