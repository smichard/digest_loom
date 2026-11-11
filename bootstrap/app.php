<?php

use App\Http\Controllers\NewsletterArchiveController;
use App\Monitoring\ErrorReporter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->use([
            \App\Http\Middleware\TrustProxies::class,
            \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
            \App\Http\Middleware\SecureRequestDefaults::class,
        ]);
        $middleware->alias([
            'newsletter.available' => \App\Http\Middleware\EnsureNewslettersAvailable::class,
            'mcp.token' => \App\Http\Middleware\McpAuthenticate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // To the error tracker as well when SENTRY_DSN is set; the log gets every exception as before
        $exceptions->reportable(function (Throwable $exception) {
            ErrorReporter::report($exception);
        });

        // Page visits over a rate limit get a page with the message; JSON requests keep the JSON 429. The public sign-up
        // answers with its own page
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 429 && !$request->expectsJson() && !$request->route()?->getController() instanceof NewsletterArchiveController) {
                return Inertia::render('Error', ['message' => 'Too many requests, try again in a moment.'])
                    ->toResponse($request)
                    ->setStatusCode(429)
                    ->withHeaders(['Retry-After' => $response->headers->get('Retry-After')]);
            }

            return $response;
        });
    })->create();
