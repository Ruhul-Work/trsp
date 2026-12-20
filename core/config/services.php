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

    'adareach' => [
        'base_url' => env('ADAREACH_BASE_URL', 'https://api.mobireach.com.bd'),
        'send_path' => env('ADAREACH_SEND_PATH', '/sms/send'),
        'sender' => env('ADAREACH_SENDER', 'adaReach'),

        // Option A: provide a static bearer token (no login request).
        'token' => env('ADAREACH_TOKEN'),

        // Option B: token endpoint (token is cached for 1 hour).
        'auth_url' => env('ADAREACH_AUTH_URL'),
        'auth_payload' => env('ADAREACH_AUTH_PAYLOAD'), // JSON string
        'token_json_path' => env('ADAREACH_TOKEN_JSON_PATH', 'token'),
        'token_cache_key' => env('ADAREACH_TOKEN_CACHE_KEY', 'adareach_sms_token'),
        'token_ttl_seconds' => env('ADAREACH_TOKEN_TTL_SECONDS', 3600),

        'timeout_seconds' => env('ADAREACH_TIMEOUT_SECONDS', 15),

        // SSL verification (fix cURL error 60 by providing CA bundle path).
        // - true: verify SSL (recommended)
        // - false: disable verification (ONLY for local testing)
        // - "C:\\path\\to\\cacert.pem": verify with specific CA bundle
        'ssl_verify' => env('ADAREACH_SSL_VERIFY', true),
        'ca_bundle' => env('ADAREACH_CA_BUNDLE'),
    ],

    // bKash tokenized checkout, used by BkashController.
    // Live:    https://tokenized.pay.bka.sh/v1.2.0-beta
    // Sandbox: https://tokenized.sandbox.bka.sh/v1.2.0-beta
    'bkash' => [
        'base_url' => env('BKASH_BASE_URL'),
        'username' => env('BKASH_USERNAME'),
        'password' => env('BKASH_PASSWORD'),
        'app_key' => env('BKASH_APP_KEY'),
        'app_secret' => env('BKASH_APP_SECRET'),
    ],

];
