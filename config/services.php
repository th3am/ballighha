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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'whatsapp_gateway' => [
        'base_url' => env('WHATSAPP_GATEWAY_BASE_URL', 'http://127.0.0.1:3000/api'),
        'api_key' => env('WHATSAPP_GATEWAY_API_KEY'),
        'timeout' => (float) env('WHATSAPP_GATEWAY_TIMEOUT', 30),
        'status_timeout' => (float) env('WHATSAPP_GATEWAY_STATUS_TIMEOUT', 120),
        'max_sessions_per_user' => (int) env('WHATSAPP_MAX_SESSIONS_PER_USER', 3),
    ],

];
