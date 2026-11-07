<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HSTS Max Age
    |--------------------------------------------------------------------------
    |
    | The max-age in seconds of the Strict-Transport-Security header sent on
    | responses to HTTPS requests. 0 switches the header off.
    |
    */

    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),

];
