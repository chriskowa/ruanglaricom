<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi untuk integrasi Midtrans payment gateway
    |
    */

    'merchant_id' => env('MIDTRANS_MERCHANT_ID', ''),
    'client_key' => env('MIDTRANS_IS_PRODUCTION', false)
        ? env('MIDTRANS_CLIENT_KEY', '')
        : env('MIDTRANS_CLIENT_KEY_SANDBOX', ''),
    'server_key' => env('MIDTRANS_IS_PRODUCTION', false)
        ? env('MIDTRANS_SERVER_KEY', '')
        : env('MIDTRANS_SERVER_KEY_SANDBOX', ''),
    'client_key_sandbox' => env('MIDTRANS_CLIENT_KEY_SANDBOX', ''),
    'server_key_sandbox' => env('MIDTRANS_SERVER_KEY_SANDBOX', ''),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),

    /*
    |--------------------------------------------------------------------------
    | Testing Mode
    |--------------------------------------------------------------------------
    |
    | Jika true, pembayaran akan otomatis approved tanpa melalui Midtrans
    | Berguna untuk development dan testing
    |
    */

    'testing_mode' => env('MIDTRANS_TESTING_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Midtrans API Endpoints
    |--------------------------------------------------------------------------
    |
    | Endpoint untuk sandbox dan production
    |
    */

    'base_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com',

    'base_url_sandbox' => 'https://app.sandbox.midtrans.com',

    'notification_url' => env('MIDTRANS_NOTIFICATION_URL', ''),
];
