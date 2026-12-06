<?php

return [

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

    // Calles de OpenStreetMap para generar manzanas reales (App\Services\Osm\OverpassClient)
    'overpass' => [
        'endpoints' => array_values(array_filter(array_map('trim', explode(',', (string) env('OVERPASS_ENDPOINTS',
            'https://overpass-api.de/api/interpreter,https://overpass.kumi.systems/api/interpreter,https://maps.mail.ru/osm/tools/overpass/api/interpreter'))))),
        'user_agent' => env('OVERPASS_USER_AGENT', 'territorios-app/1.0'),
        'timeout' => (int) env('OVERPASS_TIMEOUT', 25),
        'cache_days' => (int) env('OVERPASS_CACHE_DAYS', 7),
        'max_km2' => (float) env('OVERPASS_MAX_KM2', 25),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
