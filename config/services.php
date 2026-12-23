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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        'meet_email'   => env('GOOGLE_MEET_EMAIL'),
    ],

    // Géocodage des villes des freelances (carte du répertoire) — voir App\Services\Geocoder
    'nominatim' => [
        'url'        => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', env('APP_NAME', 'Laravel').' ('.env('APP_URL', 'http://localhost').')'),
    ],

    'stripe' => [
        'key'            => env('STRIPE_KEY'),
        'secret'         => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_monthly'  => env('STRIPE_PRICE_STARTER_MONTHLY'),
        'price_annual'   => env('STRIPE_PRICE_STARTER_ANNUAL'),
    ],

    'recaptcha' => [
        'secret' => env('RECAPTCHA_PRIVATE_KEY'),
    ],

    'migration_webhook_token' => env('MIGRATION_WEBHOOK_TOKEN'),

];
