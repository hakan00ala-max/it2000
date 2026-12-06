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
];
