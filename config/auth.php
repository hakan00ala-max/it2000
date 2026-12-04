<?php

// Full replacement for config/auth.php (Laravel 11/12): customers use the default "web" guard, staff use "staff".
return [
    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'customers'),
    ],

    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'customers'],
        'staff' => ['driver' => 'session', 'provider' => 'staff_users'],
    ],

    'providers' => [
        'customers' => ['driver' => 'eloquent', 'model' => App\Models\Customer::class],
        'staff_users' => ['driver' => 'eloquent', 'model' => App\Models\StaffUser::class],
    ],

    // Neither customers (OTP) nor staff use e-mail password reset in v1.
    'passwords' => [
        'customers' => ['provider' => 'customers', 'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'), 'expire' => 60, 'throttle' => 60],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
