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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Telegram bot (Phase J). The token and the webhook secret are never logged or printed.
    // sender: "auto" = Telegram when a token is set and the app is not local, otherwise the dev
    // inbox; "telegram" forces Telegram (also locally, for the real test); "dev" forces the dev
    // inbox. Without a token the dev inbox is always used.
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'sender' => env('TELEGRAM_SENDER', 'auto'),
        'api_base' => 'https://api.telegram.org',
        'timeout' => 10,
    ],

    // Malaysia Holiday API (J6): no key. Only the sync (holidays:sync, the scheduler or the admin
    // Sync button) calls it; pages read the public_holidays table. state_code: the club's state.
    'holidays' => [
        'base_url' => env('HOLIDAYS_BASE_URL', 'https://malaysia-holiday.dydxsoft.my'),
        'state_code' => env('HOLIDAY_STATE_CODE', 'SGR'),
        'timeout' => 15,
    ],

];
