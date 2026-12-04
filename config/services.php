<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    'nabda_otp' => [
        'base_url' => env('NABDA_OTP_BASE_URL', 'https://api.nabdaotp.com'),
        'api_key' => env('NABDA_OTP_API_KEY'),
        'timeout' => (int) env('NABDA_OTP_TIMEOUT', 15),
        'connect_timeout' => (int) env('NABDA_OTP_CONNECT_TIMEOUT', 5),
        'retry_times' => (int) env('NABDA_OTP_RETRY_TIMES', 3),
        'retry_sleep_ms' => (int) env('NABDA_OTP_RETRY_SLEEP_MS', 100),
        'default_template' => env('NABDA_OTP_DEFAULT_TEMPLATE', 'رمز التحقق الخاص بك هو: :code'),
        'default_country_code' => env('NABDA_OTP_DEFAULT_COUNTRY_CODE', '213'),
    ],

    'algeria_otp' => [
        'base_url' => env('ALGERIA_OTP_BASE_URL', 'https://api.algeriaotp.com'),
        'api_key' => env('ALGERIA_OTP_API_KEY'),
        'timeout' => (int) env('ALGERIA_OTP_TIMEOUT', 15),
        'connect_timeout' => (int) env('ALGERIA_OTP_CONNECT_TIMEOUT', 5),
        'retry_times' => (int) env('ALGERIA_OTP_RETRY_TIMES', 2),
        'retry_sleep_ms' => (int) env('ALGERIA_OTP_RETRY_SLEEP_MS', 200),
        'default_locale' => env('ALGERIA_OTP_DEFAULT_LOCALE', 'fr'),
    ],
];
