<?php
// Merge into config/auth.php of the fresh Laravel project.

return [
    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'customers'],          // shop customers (OTP login)
        'staff' => ['driver' => 'session', 'provider' => 'staff_users'],      // admin panel
    ],
    'providers' => [
        'customers' => ['driver' => 'eloquent', 'model' => App\Models\Customer::class],
        'staff_users' => ['driver' => 'eloquent', 'model' => App\Models\StaffUser::class],
    ],
];
