<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Billing
    |--------------------------------------------------------------------------
    |
    | A free plan and two paid plans (Pro and Premium), sold through Paddle
    | as merchant of record, for installations run as SaaS. Off unless
    | BILLING_ENABLED=true and every Paddle setting below is set; without
    | billing every user has the LIMIT_* values and all features
    | (config/limits.php).
    |
    */

    'enabled' => (bool) env('BILLING_ENABLED', false),

    // The paid plans' names, shown in the Plan menu and in upgrade notes
    'plan_name' => (string) env('BILLING_PLAN_NAME', 'Pro'),
    'premium_plan_name' => (string) env('BILLING_PREMIUM_PLAN_NAME', 'Premium'),

    'paddle' => [
        // "sandbox" or "production"
        'environment' => (string) env('PADDLE_ENVIRONMENT', 'production'),
        'api_key' => (string) env('PADDLE_API_KEY', ''),
        'client_token' => (string) env('PADDLE_CLIENT_TOKEN', ''),
        'webhook_secret' => (string) env('PADDLE_WEBHOOK_SECRET', ''),
        // The Paddle price IDs (pri_…) of each paid plan; a subscription's price decides its plan
        'prices' => [
            'pro' => [
                'monthly' => (string) env('PADDLE_PRICE_PRO_MONTHLY', ''),
                'yearly' => (string) env('PADDLE_PRICE_PRO_YEARLY', ''),
            ],
            'premium' => [
                'monthly' => (string) env('PADDLE_PRICE_PREMIUM_MONTHLY', ''),
                'yearly' => (string) env('PADDLE_PRICE_PREMIUM_YEARLY', ''),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Plan Limits
    |--------------------------------------------------------------------------
    |
    | The free plan is for accounts without an entitling subscription. The
    | paid plans have every feature, their own feed limit and the LIMIT_*
    | values otherwise. 0 means unlimited.
    |
    */

    'free' => [
        'feeds' => (int) env('PLAN_FREE_FEEDS', 2),
        'starred' => (int) env('PLAN_FREE_STARRED', 500),
        'shared' => (int) env('PLAN_FREE_SHARED', 20),
        'ai' => (bool) env('PLAN_FREE_AI', false),
        'digest' => (bool) env('PLAN_FREE_DIGEST', false),
    ],
    'pro' => [
        'feeds' => (int) env('PLAN_PAID_FEEDS', 30),
    ],
    'premium' => [
        'feeds' => (int) env('PLAN_PREMIUM_FEEDS', 0),
    ],

];
