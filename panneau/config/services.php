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

    // Les alertes du panneau (groupe WINTG ALERT). Valeurs dans le .env du serveur, jamais dans le dépôt.
    'telegram' => [
        'token' => env('TELEGRAM_TOKEN'),
        'chat' => env('TELEGRAM_CHAT'),
    ],

    // Le service local Claude (Agent SDK) : adresse et secret partagé, posés par serveur/claude-agent.sh.
    'claude' => [
        'url' => env('CLAUDE_AGENT_URL', 'http://127.0.0.1:7801'),
        'secret' => env('CLAUDE_AGENT_SECRET'),
    ],

];
