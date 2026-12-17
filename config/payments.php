<?php

return [
    /*
    | PAYMENT_MODE is the single live/fake switch. PAYMENT_DRIVER is retained
    | only as a backwards-compatible default for older environments.
    */
    'mode' => env('PAYMENT_MODE', env('PAYMENT_DRIVER', 'fake') === 'fake' ? 'fake' : 'live'),
    // Off = hide "Pay online" links and ask customers to pay by cash or UPI at handover.
    'show_online_links' => (bool) env('PAYMENT_SHOW_ONLINE_LINKS', true),

    /*
    |--------------------------------------------------------------------------
    | Payment gateways
    |--------------------------------------------------------------------------
    |
    | `active` is a comma separated list of gateways offered at checkout.
    | The first entry is the default. Admins can override this from
    | Settings → Payments (stored as the `payments.active_gateways` setting).
    |
    */
    'active' => array_values(array_filter(array_map('trim', explode(',', (string) env('ACTIVE_PAYMENT_GATEWAYS', 'cashfree'))))),

    'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'cashfree' => [
        'client_id' => env('CASHFREE_CLIENT_ID'),
        'client_secret' => env('CASHFREE_CLIENT_SECRET'),
        'webhook_secret' => env('CASHFREE_WEBHOOK_SECRET'),
        'api_version' => env('CASHFREE_API_VERSION', '2023-08-01'),
        'environment' => env('CASHFREE_ENV', 'sandbox'),
        'base_url' => env('CASHFREE_BASE_URL', 'https://sandbox.cashfree.com/pg'),
        'js_url' => env('CASHFREE_JS_URL', 'https://sdk.cashfree.com/js/v3/cashfree.js'),
    ],

    'payouts' => [
        'driver' => env('PAYOUT_DRIVER', 'manual'),
        'cashfree' => [
            'webhook_secret' => env('CASHFREE_PAYOUT_WEBHOOK_SECRET'),
            'client_id' => env('CASHFREE_PAYOUT_CLIENT_ID') ?: env('CASHFREE_CLIENT_ID'),
            'client_secret' => env('CASHFREE_PAYOUT_CLIENT_SECRET') ?: env('CASHFREE_CLIENT_SECRET'),
            'api_version' => env('CASHFREE_API_VERSION', '2024-01-01'),
            'environment' => env('CASHFREE_ENV', 'sandbox'),
            'base_url' => env('CASHFREE_PAYOUT_BASE_URL', 'https://sandbox.cashfree.com'),
        ],
        'razorpayx' => [
            'webhook_secret' => env('RAZORPAYX_WEBHOOK_SECRET'),
            'key' => env('RAZORPAYX_KEY'),
            'secret' => env('RAZORPAYX_SECRET'),
            'account_number' => env('RAZORPAYX_ACCOUNT_NUMBER'),
            'base_url' => env('RAZORPAYX_BASE_URL', 'https://api.razorpay.com/v1'),
        ],
    ],
];
