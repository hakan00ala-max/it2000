<?php

use App\Http\Controllers\Admin\StaffAuthController;
use App\Http\Controllers\Auth\CustomerLoginController;
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

// ---- customers (mobile + SMS code) ----
Route::get('/login', [CustomerLoginController::class, 'showMobile'])->name('login');
Route::post('/login', [CustomerLoginController::class, 'sendCode'])->name('login.send');
Route::get('/login/code', [CustomerLoginController::class, 'showCode'])->name('login.code');
Route::post('/login/code', [CustomerLoginController::class, 'verify'])->name('login.verify');
Route::post('/logout', [CustomerLoginController::class, 'logout'])->name('logout');

// ---- staff authentication (the panel itself is in routes/admin.php) ----
Route::prefix('admin')->group(function () {
    Route::get('/login', [StaffAuthController::class, 'showLogin'])->name('staff.login');
    Route::post('/login', [StaffAuthController::class, 'login'])->name('staff.login.post');
    Route::get('/two-factor', [StaffAuthController::class, 'showTwoFactor'])->name('staff.2fa');
    Route::post('/two-factor', [StaffAuthController::class, 'verifyTwoFactor'])->name('staff.2fa.verify');

    Route::middleware(EnsureStaff::class)->group(function () {
        Route::get('/password', [StaffAuthController::class, 'showPassword'])->name('staff.password');
        Route::post('/password', [StaffAuthController::class, 'updatePassword'])->name('staff.password.update');
        Route::get('/two-factor/setup', [StaffAuthController::class, 'showTwoFactorSetup'])->name('staff.2fa.setup');
        Route::post('/two-factor/setup', [StaffAuthController::class, 'confirmTwoFactorSetup'])->name('staff.2fa.setup.confirm');
        Route::post('/logout', [StaffAuthController::class, 'logout'])->name('staff.logout');
    });
});
