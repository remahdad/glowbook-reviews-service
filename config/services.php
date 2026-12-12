<?php

// ينزل مكان config/services.php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services (الافتراضي من Laravel)
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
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

    /*
    |--------------------------------------------------------------------------
    | GlowBook microservices (الجديد)
    |--------------------------------------------------------------------------
    */

    'users' => [
        'url' => env('USERS_API_URL', 'http://localhost:8001'),
    ],

    'bookings' => [
        'url' => env('BOOKINGS_API_URL', 'http://localhost:8002'),
    ],

];