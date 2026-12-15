<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Host cron (every minute):  * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1

Schedule::call(function () {
    // carts with no activity for 2 hours become "abandoned" (shown in admin -> سفارش‌های ناتمام)
    DB::table('carts')->where('status', 'active')->where('last_activity_at', '<', now()->subHours(2))
        ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('cart_items')->whereColumn('cart_items.cart_id', 'carts.id'))
        ->update(['status' => 'abandoned']);
})->hourly()->name('abandon-carts');

// unpaid orders past their payment deadline are canceled. Only for tidiness: an expired order is already
// refused by Order::isPayable() and an expired stock reservation stops counting by itself.
Schedule::call(fn () => app(\App\Services\OrderService::class)->expireUnpaid())->everyTenMinutes()->name('expire-unpaid-orders')->withoutOverlapping();

Schedule::call(function () {
    DB::table('otp_codes')->where('created_at', '<', now()->subDay())->delete();
    DB::table('login_attempts')->where('created_at', '<', now()->subDays(90))->delete();
    DB::table('page_views')->where('created_at', '<', now()->subDays(180))->delete();
    DB::table('carts')->whereNull('customer_id')->where('last_activity_at', '<', now()->subDays(30))->delete();
})->daily()->name('cleanup');
