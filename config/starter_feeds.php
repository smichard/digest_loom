<?php

use App\Feeds\StarterFeeds;

return [

    /*
    |--------------------------------------------------------------------------
    | Starter Feeds
    |--------------------------------------------------------------------------
    |
    | The feeds a newly created account gets once. STARTER_FEEDS is a JSON list
    | of {"title": "...", "url": "...", "tags": ["..."]}; tags are optional and
    | default to ["recommended"]. Not set keeps the default list, an empty
    | value or [] means no starter feeds.
    |
    */

    'feeds' => match ($value = env('STARTER_FEEDS')) {
        null => StarterFeeds::DEFAULTS,
        default => trim((string) $value),
    },

];
