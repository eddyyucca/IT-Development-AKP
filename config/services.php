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

    // Server absensi BioTime (ZKTeco). Autentikasi HTTP Basic.
    'biotime' => [
        'base_url' => env('BIOTIME_BASE_URL'),
        'username' => env('BIOTIME_USERNAME'),
        'password' => env('BIOTIME_PASSWORD'),
        'timeout' => max(10, (int) env('BIOTIME_TIMEOUT', 60)),
        'page_size' => 500,
    ],


    'akpmail' => [
        'url' => env('MAILSVC_URL'),
        'token' => env('MAILSVC_TOKEN'),
    ],

];
