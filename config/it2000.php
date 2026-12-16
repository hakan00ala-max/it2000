<?php

return [
    'otp' => [
        'length' => 6,
        'ttl_seconds' => 120,        // code lifetime
        'resend_seconds' => 60,      // wait between two requests for the same mobile
        'max_attempts' => 5,         // wrong guesses per code
        'max_per_mobile' => 5,       // codes per mobile per 30 minutes
        'max_per_ip' => 20,          // codes per IP per hour
    ],
    'staff' => [
        'two_factor_required' => env('STAFF_2FA_REQUIRED', true),
        'login_max_attempts' => 5,   // per identifier+IP, then 5 minute lock
        'login_max_attempts_per_account' => 20, // per identifier from all IPs, then 15 minute lock
    ],
    // Stock reservation while the customer is at the bank (App\Services\StockService).
    'stock' => [
        'reservation_minutes' => (int) env('STOCK_RESERVATION_MINUTES', 20),
        // How long each bank lets the customer stay on its payment page. The reservation is never shorter.
        'gateway_window_minutes' => [
            'zarinpal' => 20,
            'test' => 20,
        ],
    ],
    // Fake bank (App\Services\Payment\Gateways\TestGateway) on the staging copy: works only with APP_ENV=staging.
    // Has no effect with APP_ENV=production.
    'payment' => [
        'test_gateway' => (bool) env('PAYMENT_TEST_GATEWAY', false),
    ],
    'orders' => [
        // an unpaid order can be paid from "my orders" for this long after it was placed, then it expires
        'pay_within_hours' => (int) env('ORDER_PAY_WITHIN_HOURS', 24),
    ],
    // Approximate location + ISP of the customer's IP on the admin order page (App\Support\IpLookup).
    // Looked up the first time staff open the order, then saved on it. The IP is sent to the provider.
    'ip_lookup' => [
        'enabled' => env('IP_LOOKUP_ENABLED', true),
        'providers' => array_filter(explode(',', env('IP_LOOKUP_PROVIDERS', 'ipwhois,ipapi'))),
        'timeout' => 3,          // seconds per provider
        'retry_minutes' => 30,   // after a failed lookup, do not try that IP again for this long
    ],
];
