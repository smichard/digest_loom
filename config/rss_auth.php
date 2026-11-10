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
        // Members of these groups (comma-separated, from the groups claim) are administrators
        'admin_groups' => env('OIDC_ADMIN_GROUPS', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Sign-In
    |--------------------------------------------------------------------------
    |
    | Single-use sign-in links sent by email; the first use creates the
    | account. Needs configured mail (config/mail.php "configured"). Without
    | AUTH_EMAIL_ALLOWED or AUTH_EMAIL_ALLOW_ALL=true nobody is admitted.
    |
    */

    'email' => [
        'enabled' => (bool) env('AUTH_EMAIL_ENABLED', false),
        // Comma-separated addresses and @domain entries
        'allowed' => env('AUTH_EMAIL_ALLOWED', ''),
        'allow_all' => (bool) env('AUTH_EMAIL_ALLOW_ALL', false),
        // Remember cookies of email users are accepted this long after the last sign-in by link
        'session_days' => (int) env('AUTH_EMAIL_SESSION_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Administrators
    |--------------------------------------------------------------------------
    |
    | Accounts whose verified email is in ADMIN_EMAILS (comma-separated,
    | case-insensitive), OIDC accounts in a group of OIDC_ADMIN_GROUPS and the
    | local account may open the admin console.
    |
    */

    'admin_emails' => env('ADMIN_EMAILS', ''),

];
