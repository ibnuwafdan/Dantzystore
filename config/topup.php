<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demo / Sandbox Mode
    |--------------------------------------------------------------------------
    | When APP_MODE=demo, external gateways use sandbox/simulator drivers and
    | the internal /simulator routes are accessible.
    */
    'mode' => env('APP_MODE', 'sandbox'),

    'is_demo' => env('APP_MODE', 'sandbox') === 'demo',

    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'sandbox'),
        'callback_secret' => env('PAYMENT_CALLBACK_SECRET', env('APP_ENV') === 'testing' ? 'testing-payment-secret' : ''),
        'whitelist_ips' => array_filter(explode(',', env('PAYMENT_WHITELIST_IPS', '127.0.0.1,::1'))),
    ],

    'supplier' => [
        'driver' => env('SUPPLIER_DRIVER', 'sandbox'),
        'callback_secret' => env('SUPPLIER_CALLBACK_SECRET', env('APP_ENV') === 'testing' ? 'testing-supplier-secret' : ''),
        'whitelist_ips' => array_filter(explode(',', env('SUPPLIER_WHITELIST_IPS', '127.0.0.1,::1'))),
        'timeout_seconds' => 30,
        'max_retries' => 3,
    ],

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'),
    ],

    'invoice_expiry_minutes' => (int) env('INVOICE_EXPIRY_MINUTES', 60),
];
