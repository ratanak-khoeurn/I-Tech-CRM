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

    'face' => [
        'url' => env('FACE_API_URL', 'http://127.0.0.1:8001'),
    ],

    'attendance_device' => [
        'token' => env('ATTENDANCE_DEVICE_TOKEN'),
    ],

    'attendance_late' => [
        'after' => env('ATTENDANCE_LATE_AFTER', '08:10'),
        // A student's own class start is the yardstick; this is how many minutes past it they may
        // still scan on time.
        'student_grace' => (int) env('ATTENDANCE_LATE_STUDENT_GRACE', 15),
    ],

];
