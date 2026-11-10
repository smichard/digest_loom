<?php

use App\Auth\OidcException;
use App\Limits\QuotaExceeded;
use App\Monitoring\Redactor;
use App\Version;

return [

    /*
    |--------------------------------------------------------------------------
    | Error Reporting
    |--------------------------------------------------------------------------
    |
    | Unexpected errors and failed queue jobs go to Sentry or a compatible
    | service such as GlitchTip when SENTRY_DSN is set; without it nothing is
    | sent. Events carry the account ID but no personal data, request bodies,
    | cookies or tokens (App\Monitoring\Redactor). The settings not set here
    | keep the SDK's defaults.
    |
    */

    'dsn' => env('SENTRY_DSN'),

    'release' => Version::NUMBER,

    'environment' => env('SENTRY_ENVIRONMENT', env('APP_ENV', 'production')),

    // Performance tracing is off unless a rate above 0 is set
    'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0),

    'send_default_pii' => false,

    'max_request_body_size' => 'never',

    // Refusals shown to the user; Laravel itself never reports validation errors, 401s and HttpExceptions (404, 429)
    'ignore_exceptions' => [QuotaExceeded::class, OidcException::class],

    // Static method callables, so the configuration can still be cached
    'before_send' => [Redactor::class, 'beforeSend'],
    'before_breadcrumb' => [Redactor::class, 'beforeBreadcrumb'],

];
