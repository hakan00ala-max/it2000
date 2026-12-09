<?php

use App\Http\Controllers\Admin\{ArticleController, AttributeController, AuditController, BannerController, BrandController, CartAdminController, CategoryController, CommentAdminController, ContactAdminController, CustomerAdminController, DashboardController, ImpersonateController, MaintenanceController, SiteSwitchController, DiscountController, GatewayController, LicenseController, MenuItemController, MessageTemplateController, OrderController, RoleController, ProductController, ReminderController, ReportController, SettingsController, ShippingMethodController, StaffController, UsedItemController};
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(EnsureStaff::class)->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('staff.dashboard');

    // generic CRUD screens: index / create / store / edit / update / destroy
    $crud = [
        'products' => ProductController::class, 'categories' => CategoryController::class, 'attributes' => AttributeController::class, 'brands' => BrandController::class,
        'used' => UsedItemController::class, 'banners' => BannerController::class, 'articles' => ArticleController::class, 'licenses' => LicenseController::class,
        'gateways' => GatewayController::class, 'shipping' => ShippingMethodController::class, 'menu' => MenuItemController::class, 'templates' => MessageTemplateController::class,
        'staff' => StaffController::class, 'discounts' => DiscountController::class, 'reminders' => ReminderController::class,
    ];
    foreach ($crud as $name => $ctrl) {
        Route::get("/$name", [$ctrl, 'index'])->name("admin.$name.index");
        Route::get("/$name/create", [$ctrl, 'create'])->name("admin.$name.create");
        Route::post("/$name", [$ctrl, 'store'])->name("admin.$name.store");
        Route::get("/$name/{id}/edit", [$ctrl, 'edit'])->whereNumber('id')->name("admin.$name.edit");
        Route::post("/$name/{id}", [$ctrl, 'update'])->whereNumber('id')->name("admin.$name.update");
        Route::post("/$name/{id}/delete", [$ctrl, 'destroy'])->whereNumber('id')->name("admin.$name.destroy");
    }
    Route::post('/discounts/{id}/toggle', [DiscountController::class, 'toggle'])->name('admin.discounts.toggle');
    Route::post('/reminders/{id}/done', [ReminderController::class, 'done'])->whereNumber('id')->name('admin.reminders.done');
    Route::post('/banners/{id}/toggle', [BannerController::class, 'toggle'])->name('admin.banners.toggle');
    Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('admin.roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
    Route::get('/roles/{id}/edit', [RoleController::class, 'edit'])->whereNumber('id')->name('admin.roles.edit');
    Route::post('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->name('admin.roles.update');
    Route::post('/roles/{id}/delete', [RoleController::class, 'destroy'])->whereNumber('id')->name('admin.roles.destroy');
    Route::post('/staff/{id}/reset-2fa', [StaffController::class, 'reset2fa'])->name('admin.staff.reset2fa');

    Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('admin.orders.show');
    Route::post('/orders/{id}/status', [OrderController::class, 'status'])->name('admin.orders.status');
    Route::post('/orders/{id}/note', [OrderController::class, 'note'])->name('admin.orders.note');
    Route::post('/orders/{id}/shipment', [OrderController::class, 'shipment'])->name('admin.orders.shipment');
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->name('admin.orders.cancel');
    Route::post('/orders/{id}/refund', [OrderController::class, 'refund'])->name('admin.orders.refund');

    Route::get('/carts', [CartAdminController::class, 'index'])->name('admin.carts.index');
    Route::post('/carts/{id}/followup', [CartAdminController::class, 'followup'])->name('admin.carts.followup');
    Route::get('/comments', [CommentAdminController::class, 'index'])->name('admin.comments.index');
    Route::post('/comments/{id}', [CommentAdminController::class, 'update'])->name('admin.comments.update');
    Route::get('/customers', [CustomerAdminController::class, 'index'])->name('admin.customers.index');
    Route::get('/customers/{id}', [CustomerAdminController::class, 'show'])->name('admin.customers.show');
    Route::post('/customers/{id}/toggle', [CustomerAdminController::class, 'toggle'])->name('admin.customers.toggle');
    Route::get('/contacts', [ContactAdminController::class, 'index'])->name('admin.contacts.index');
    Route::post('/contacts/{id}/read', [ContactAdminController::class, 'read'])->name('admin.contacts.read');
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');
    Route::get('/audit', [AuditController::class, 'index'])->name('admin.audit');

    Route::post('/switch/payments', [SiteSwitchController::class, 'payments'])->name('admin.switch.payments');
    Route::post('/maintenance/on', [MaintenanceController::class, 'enable'])->name('admin.maintenance.on');
    Route::get('/maintenance/preview', [MaintenanceController::class, 'preview'])->name('admin.maintenance.preview');
    Route::post('/maintenance/off', [MaintenanceController::class, 'disable'])->name('admin.maintenance.off');

    Route::get('/impersonate', [ImpersonateController::class, 'index'])->name('impersonate.index');
    Route::get('/impersonate/staff/{id}', [ImpersonateController::class, 'showStaff'])->whereNumber('id')->name('impersonate.staff');
    Route::post('/impersonate/staff/{id}', [ImpersonateController::class, 'startStaff'])->whereNumber('id')->middleware('throttle:10,1')->name('impersonate.staff.start');
    Route::get('/impersonate/customer/{id}', [ImpersonateController::class, 'showCustomer'])->whereNumber('id')->name('impersonate.customer');
    Route::post('/impersonate/customer/{id}', [ImpersonateController::class, 'startCustomer'])->whereNumber('id')->middleware('throttle:10,1')->name('impersonate.customer.start');
    Route::post('/impersonate/stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop');

    Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
    Route::post('/settings/test-sms', [SettingsController::class, 'testSms'])->name('admin.settings.test_sms');
    Route::post('/settings/test-telegram', [SettingsController::class, 'testTelegram'])->name('admin.settings.test_telegram');
    Route::post('/settings/{section}', [SettingsController::class, 'save'])->name('admin.settings.save');
});
