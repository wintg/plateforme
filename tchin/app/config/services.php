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

    // Shopify (4 nov. 2026) : l'app « Tchin » du compte Shopify Partner (voir App\Services\Shopify).
    'shopify' => [
        'client_id'     => env('SHOPIFY_CLIENT_ID'),
        'client_secret' => env('SHOPIFY_CLIENT_SECRET'),
    ],

    // L'app officielle de la caisse Shopify (Payments Partner), quand Shopify l'aura acceptée (4 nov. 2026).
    'shopify_paiements' => [
        'client_id'     => env('SHOPIFY_PAIEMENTS_CLIENT_ID'),
        'client_secret' => env('SHOPIFY_PAIEMENTS_CLIENT_SECRET'),
        'lien'          => env('SHOPIFY_PAIEMENTS_LIEN'), // l'app dans l'App Store de Shopify (pour passer les marchands à la nouvelle app)
    ],

];
