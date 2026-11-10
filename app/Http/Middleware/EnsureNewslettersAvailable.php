<?php

namespace App\Http\Middleware;

use App\Newsletter\Newsletters;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The newsletter's pages and endpoints answer 404 while the installation offers no newsletters. Their data stays.
 */
class EnsureNewslettersAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Newsletters::available(), 404);

        return $next($request);
    }
}
