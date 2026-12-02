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

    'duitku' => [
        'sandbox' => env('DUITKU_SANDBOX', true),
        'merchant_code' => env('DUITKU_MERCHANT_CODE', 'DS38918'),
        'api_key' => env('DUITKU_API_KEY', '91999e6bd9ab21caeb3d8d1429d468b3'),
        'return_url' => env('DUITKU_RETURN_URL', 'https://sterida.my.id/raka'),
        'callback_url' => env('DUITKU_CALLBACK_URL', 'https://sterida.my.id/raka/callback.php'),
    ],

];
