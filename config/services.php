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

    // Self-hosted Evolution API (WhatsApp bridge). One shared server for
    // every tenant -- each lojista gets their own "instance" on it (named
    // after their subdomain), not a separate deployment.
    'evolution' => [
        'url' => env('EVOLUTION_API_URL'),
        'key' => env('EVOLUTION_API_KEY'),
    ],

    // LewSoft's OWN Asaas account, used to charge tenants the LSHubs
    // subscription itself -- entirely separate from each tenant's own
    // asaas_api_key (which is THEIR account, for billing THEIR customers).
    'platform_asaas' => [
        'url' => env('PLATFORM_ASAAS_URL', 'https://api-sandbox.asaas.com/v3'),
        'key' => env('PLATFORM_ASAAS_KEY'),
        'webhook_token' => env('PLATFORM_ASAAS_WEBHOOK_TOKEN'),
    ],

];
