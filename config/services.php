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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'pix' => [
        'driver' => env('PIX_DRIVER', 'brcode'), // brcode | asaas
    ],

    'pix_webhook' => [
        'secret' => env('PIX_WEBHOOK_SECRET'),
    ],

    'asaas' => [
        'env' => env('ASAAS_ENV', 'sandbox'), // sandbox | production
        'base_url' => env('ASAAS_BASE_URL'),
        'api_key' => env('ASAAS_API_KEY'),
        'webhook_token' => env('ASAAS_WEBHOOK_TOKEN'),
        'pix_address_key' => env('ASAAS_PIX_ADDRESS_KEY'),
        'expiration_seconds' => (int) env('ASAAS_PIX_EXPIRATION_SECONDS', 1800),
        'timeout' => (int) env('ASAAS_TIMEOUT', 15),
    ],

    'whatsapp' => [
        'enabled' => filter_var(env('WHATSAPP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'url' => rtrim((string) env('WHATSAPP_URL', 'http://127.0.0.1:8080'), '/'),
        'key' => env('WHATSAPP_KEY'),
        'instance' => env('WHATSAPP_INSTANCE', 'pedidos_dev'),
        'timeout' => (int) env('WHATSAPP_TIMEOUT', 10),
        'alert_webhook_url' => env('WHATSAPP_ALERT_WEBHOOK_URL'),
        'alert_email' => env('WHATSAPP_ALERT_EMAIL'),
    ],

];
