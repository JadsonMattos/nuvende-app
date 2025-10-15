<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Nuvende API Configuration
    |--------------------------------------------------------------------------
    |
    | Configurações para integração com a API da Nuvende
    |
    */

    'env' => env('NUVENDE_ENV', 'homologacao'),

    'base_url' => env('NUVENDE_BASE_URL', 'https://api-h.nuvende.com.br'),

    'client_id' => env('NUVENDE_CLIENT_ID'),

    'client_secret' => env('NUVENDE_CLIENT_SECRET'),

    'pix_key' => env('NUVENDE_PIX_KEY'),

    'account_id' => env('NUVENDE_ACCOUNT_ID'),

    /*
    |--------------------------------------------------------------------------
    | API Endpoints
    |--------------------------------------------------------------------------
    */

    'endpoints' => [
        'auth' => '/api/v2/auth/login',
        'pix_charges' => '/api/v2/cobranca/cob/{txid}',
        'pix_charge_status' => '/api/v2/cobranca/cob/{txid}',
        'pix_charges_list' => '/api/v2/cobranca/cob',
    ],

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    */

    'timeout' => env('NUVENDE_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Retry Configuration
    |--------------------------------------------------------------------------
    */

    'retry_attempts' => env('NUVENDE_RETRY_ATTEMPTS', 3),

    'retry_delay' => env('NUVENDE_RETRY_DELAY', 1000), // milliseconds
];
