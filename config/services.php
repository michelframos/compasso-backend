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

    'whatsapp' => [
        'url' => env('WHATSAPP_API_URL', 'http://localhost:8088'),
        'api_key' => env('WHATSAPP_API_KEY'),
        'timeout' => (int) env('WHATSAPP_API_TIMEOUT', 15),
        'cota_diaria' => (int) env('WHATSAPP_COTA_DIARIA', 1000),
        'intervalo_segundos' => (int) env('WHATSAPP_INTERVALO_SEGUNDOS', 3),
    ],

    'billing' => [
        'url' => env('BILLING_GATEWAY_URL'),
        'api_key' => env('BILLING_GATEWAY_API_KEY'),
        'enabled' => env('BILLING_ENABLED', false),
        'timeout' => (int) env('BILLING_GATEWAY_TIMEOUT', 15),
        'subconta_income_value' => (float) env('BILLING_SUBACCOUNT_INCOME_VALUE', 25000),
    ],

    'cep' => [
        'driver' => env('CEP_PROVIDER', 'viacep'),
        'viacep_url' => env('VIACEP_URL', 'https://viacep.com.br/ws'),
        'timeout' => (int) env('CEP_TIMEOUT', 5),
    ],

];
