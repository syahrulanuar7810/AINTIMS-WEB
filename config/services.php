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

    'gatekeeper' => [
        'token' => env('GATEKEEPER_API_TOKEN'),
    ],

    'ainedu' => [
        'token'          => env('AINEDU_API_TOKEN'),
        'url'            => env('AINEDU_PORTAL_URL', 'https://ainedu.ainmedicare.com.my'),
        'attendance_url' => env('AINEDU_ATTENDANCE_URL', 'https://ainedu.ainmedicare.com.my/self-attendance/'),
        'quiz_url'       => env('AINEDU_QUIZ_URL', 'https://ainedu.ainmedicare.com.my/quiz'),
        'clock_events_enabled' => env('AINEDU_CLOCK_EVENTS_ENABLED', false),
        'clock_events_token' => env('AINEDU_CLOCK_EVENTS_TOKEN'),
    ],

];
