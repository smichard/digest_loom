<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email Digests
    |--------------------------------------------------------------------------
    |
    | A regular email of the new posts, which each user turns on in the
    | Digest menu. Off unless DIGEST_ENABLED=true and account email is
    | configured (config/mail.php "configured").
    |
    */

    'enabled' => (bool) env('DIGEST_ENABLED', false),

];
