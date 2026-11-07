<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SecureRequestDefaults
{
    /**
     * Mark cookies Secure for HTTPS requests unless SESSION_SECURE_COOKIE is set,
     * and add HSTS to responses for HTTPS requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('session.secure') === null) {
            config(['session.secure' => $request->isSecure()]);
            // The cookie jar (remember cookie, cookie()) copies its default when it is first resolved
            Cookie::setDefaultPathAndDomain(
                config('session.path'),
                config('session.domain'),
                $request->isSecure(),
                config('session.same_site'),
            );
        }

        /** @var Response $response */
        $response = $next($request);

        $maxAge = (int) config('security.hsts_max_age');
        if ($request->isSecure() && $maxAge > 0) {
            $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}");
        }

        return $response;
    }
}
