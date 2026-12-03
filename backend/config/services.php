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

    'n8n' => [
        'webhook_url' => env('N8N_WA_WEBHOOK_URL', 'http://n8n:5678/webhook/sikp-whatsapp-reminder'),
        'token' => env('N8N_WA_WEBHOOK_TOKEN'),
    ],

    // Pemilihan gateway WhatsApp: 'fonnte' (kirim langsung via api.fonnte.com) atau 'n8n' (webhook).
    'whatsapp' => [
        'driver' => env('WA_DRIVER', 'n8n'),
    ],

    'fonnte' => [
        'url' => env('FONNTE_API_URL', 'https://api.fonnte.com/send'),
        'token' => env('FONNTE_TOKEN'),
        'country_code' => env('FONNTE_COUNTRY_CODE', '62'),
    ],

];
