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

    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID', 'sos-trabalho-senac'),
        'web_api_key' => env('FIREBASE_WEB_API_KEY'),
        'web_app_id' => env('FIREBASE_WEB_APP_ID', '1:133640508031:web:ad946e034e415d25a8e54a'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN', 'sos-trabalho-senac.firebaseapp.com'),
    ],

    // Código estático opcional apenas para a apresentação local do app.
    'sos_admin_demo_totp_code' => env('SOS_ADMIN_DEMO_TOTP_CODE'),

    'dialogflow' => [
        'project_id' => env('DIALOGFLOW_PROJECT_ID'),
        'credentials' => env('DIALOGFLOW_CREDENTIALS'),
        'language' => env('DIALOGFLOW_LANGUAGE', 'pt-BR'),
    ],
];
