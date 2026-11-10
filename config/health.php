<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Health Monitoring
    |--------------------------------------------------------------------------
    |
    | GET /health reports the state of the database, queue, scheduler, feed
    | updates, mail, disk and backups to requests with HEALTH_TOKEN, as a
    | bearer token or ?token=. Without a token it is 404. When HEARTBEAT_URL
    | is set, the scheduler requests it every 5 minutes while the
    | installation is not failing.
    |
    */

    'token' => env('HEALTH_TOKEN'),

    // The oldest waiting job: degraded above this age, failing above three times it
    'queue_max_age_minutes' => (int) env('HEALTH_QUEUE_MAX_AGE_MINUTES', 15),

    // Free space on the storage volume: degraded below this share, failing below 2 %
    'disk_min_free_percent' => (float) env('HEALTH_DISK_MIN_FREE_PERCENT', 10),

    'heartbeat_url' => env('HEARTBEAT_URL'),

];
