<?php

return [
    'hotelbeds' => [
        'key' => env('HOTELBEDS_API_KEY'),
        'secret' => env('HOTELBEDS_API_SECRET'),
        'url' => env('HOTELBEDS_BASE_URL', 'https://api.test.hotelbeds.com'),
    ],

    'google_routes' => ['key' => env('GOOGLE_ROUTES_API_KEY')],
    'flightapi' => ['key' => env('FLIGHTAPI_KEY')],
    

    'railcore' => [
    'key' => env('RAILCORE_KEY'),
    'base_url' => 'https://ir.railcore.tech/v1',
],
    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
