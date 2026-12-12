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

    'zibal' => [
        // شناسه پذیرنده (merchant). برای حالت تستی مقدار «zibal» را نگه دارید.
        'merchant' => env('ZIBAL_MERCHANT', env('ZIBAL_API_KEY', 'zibal')),
        // آدرس بازگشت از درگاه؛ اگر خالی باشد از route پرداخت استفاده می‌شود.
        'callback_url' => env('ZIBAL_CALLBACK_URL'),
        'base_url' => env('ZIBAL_BASE_URL', 'https://gateway.zibal.ir'),
    ],

    'spotplayer' => [
        // کلید API پنل اسپات پلیر
        'api_key' => env('SPOTPLAYER_API_KEY'),
        'base_url' => env('SPOTPLAYER_BASE_URL', 'https://panel.spotplayer.ir'),
        // دامنه پخش/دانلود لایسنس‌ها
        'download_base' => env('SPOTPLAYER_DOWNLOAD_BASE', 'https://dl.spotplayer.ir'),
        // در حالت تستی لایسنس‌ها به صورت test ساخته می‌شوند
        'test_mode' => env('SPOTPLAYER_TEST_MODE', false),
    ],

];
