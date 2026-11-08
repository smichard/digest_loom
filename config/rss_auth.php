<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Local Login
    |--------------------------------------------------------------------------
    |
    | One local account from the environment. The password is never stored in
    | the database. AUTH_PASSWORD_HASH (bcrypt, see `php artisan
    | rss:hash-password`) is preferred over a plain AUTH_PASSWORD.
    |
    */

    'username' => env('AUTH_USERNAME', ''),
    'password' => env('AUTH_PASSWORD', ''),
    'password_hash' => env('AUTH_PASSWORD_HASH', ''),

    /*
    |--------------------------------------------------------------------------
    | OIDC Login
    |--------------------------------------------------------------------------
    |
    | Authorization code flow with PKCE against any standard provider. Without
    | OIDC_ALLOWED_GROUPS, OIDC_ALLOWED_EMAILS or OIDC_ALLOW_ALL=true every
    | OIDC login is refused.
    |
    */

    'oidc' => [
        'issuer' => rtrim((string) env('OIDC_ISSUER', ''), '/'),
        'client_id' => env('OIDC_CLIENT_ID', ''),
        'client_secret' => env('OIDC_CLIENT_SECRET', ''),
        'scopes' => env('OIDC_SCOPES', 'openid profile email groups'),
        'groups_claim' => env('OIDC_GROUPS_CLAIM', 'groups'),
        'allowed_groups' => env('OIDC_ALLOWED_GROUPS', ''),
        'allowed_emails' => env('OIDC_ALLOWED_EMAILS', ''),
        'allow_all' => (bool) env('OIDC_ALLOW_ALL', false),
        'button_label' => env('OIDC_BUTTON_LABEL', 'Sign in with SSO'),
        'redirect_uri' => env('OIDC_REDIRECT_URI', ''),
        // Remember cookies of OIDC users are accepted this long after the last OIDC login
        'session_days' => (int) env('OIDC_SESSION_DAYS', 30),
    ],

];
