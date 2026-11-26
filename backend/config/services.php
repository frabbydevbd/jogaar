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

    /*
    | Phone + OTP sign-in. Off until a driver with its credentials is set:
    | SMS_DRIVER=bulksmsbd + SMS_BULKSMSBD_API_KEY + SMS_SENDER_ID (or
    | SMS_DRIVER=log for local testing — codes go to the log). See
    | App\Services\Sms\SmsManager and docs/DEPLOYMENT.md.
    */
    'sms' => [
        'driver' => env('SMS_DRIVER'),
        'sender_id' => env('SMS_SENDER_ID'),
        'bulksmsbd' => [
            'api_key' => env('SMS_BULKSMSBD_API_KEY'),
            'url' => env('SMS_BULKSMSBD_URL', 'https://bulksmsbd.net/api/smsapi'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
