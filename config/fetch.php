<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Outbound Requests
    |--------------------------------------------------------------------------
    |
    | Feeds, article pages, images, favicons and AI endpoints are only fetched
    | from public addresses. FETCH_ALLOWED_HOSTS lists private targets that may
    | be reached anyway: comma-separated host names (any port), host:port
    | entries (that port only) or CIDR ranges and single IPs (ports 80 and 443).
    | Example: FETCH_ALLOWED_HOSTS=ollama:11434,192.168.1.0/24
    |
    */

    'allowed_hosts' => env('FETCH_ALLOWED_HOSTS', ''),

    // Response size limits in bytes; reading stops once a limit is reached
    'max_feed_bytes' => (int) env('FETCH_MAX_FEED_BYTES', 5_000_000),
    'max_page_bytes' => (int) env('FETCH_MAX_PAGE_BYTES', 1_000_000),
    'max_image_bytes' => (int) env('FETCH_MAX_IMAGE_BYTES', 1_000_000),

    // Items taken from one feed response
    'max_items' => (int) env('FETCH_MAX_ITEMS', 200),

];
