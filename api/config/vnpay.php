<?php

return [
    'tmn_code' => env('VNPAY_TMN_CODE'),
    'hash_secret' => env('VNPAY_HASH_SECRET'),
    'url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),

    // Fake payment page for local work without a VNPay account. Never active in production.
    'simulator' => env('VNPAY_SIMULATOR', false) && env('APP_ENV') !== 'production',

    'client_url' => env('CLIENT_URL', 'http://localhost:8080'),
    'hold_minutes' => (int) env('ORDER_HOLD_MINUTES', 10),
    'order_rate_limit' => (int) env('ORDER_RATE_LIMIT', 30),
];
