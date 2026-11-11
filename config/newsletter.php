<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Newsletters
    |--------------------------------------------------------------------------
    |
    | Numbered newsletter editions that each user curates from their share
    | list and sends to recipients who confirmed by email. Off unless
    | NEWSLETTER_ENABLED=true and account email is configured
    | (config/mail.php "configured").
    |
    */

    'enabled' => (bool) env('NEWSLETTER_ENABLED', false),

    // Pending and confirmed recipients per user
    'max_recipients' => (int) env('NEWSLETTER_MAX_RECIPIENTS', 500),

    // Confirmation mails (including resends) per user within 24 hours
    'invites_per_day' => (int) env('NEWSLETTER_INVITES_PER_DAY', 50),

    // Editions and confirmation mails come from <newsletter ID>@<from_domain> when set, else from MAIL_FROM_ADDRESS. The
    // mail provider has to accept any local part at this domain; mail to these addresses doesn't reach the app.
    'from_domain' => env('NEWSLETTER_FROM_DOMAIN'),

    // Edition mails per minute across the installation, so a large list doesn't trip the mail provider
    'send_per_minute' => (int) env('NEWSLETTER_SEND_PER_MINUTE', 60),

    // Privacy notice the public sign-up form links to; an http(s) URL, anything else counts as unset
    'privacy_url' => env('NEWSLETTER_PRIVACY_URL'),

];
