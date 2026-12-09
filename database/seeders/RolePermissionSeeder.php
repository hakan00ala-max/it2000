<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard.view' => 'مشاهده داشبورد',
            'reminders.manage' => 'یادآورها (تمدید هاست، دامنه، اینماد و...)',
            'products.view' => 'مشاهده محصولات',
            'products.edit' => 'ویرایش محصولات',
            'products.edit_price' => 'تغییر قیمت',
            'products.view_cost' => 'مشاهده قیمت خرید',
            'categories.manage' => 'مدیریت دسته‌ها و ویژگی‌ها',
            'banners.manage' => 'مدیریت بنرهای تبلیغاتی',
            'discounts.manage' => 'مدیریت کدهای تخفیف',
            'used_items.manage' => 'مدیریت کالای دست دوم',
            'comments.moderate' => 'تایید و رد نظرات',
            'orders.view' => 'مشاهده سفارش‌ها',
            'orders.update' => 'تغییر وضعیت سفارش',
            'orders.cancel' => 'لغو سفارش',
            'orders.refund' => 'ثبت بازپرداخت',
            'carts.view' => 'سفارش‌های ناتمام',
            'customers.view' => 'مشاهده مشتریان',
            'customers.edit' => 'ویرایش مشتریان',
            'reports.sales' => 'گزارش فروش و مالی',
            'content.manage' => 'مجله و مجوزها',
            'staff.activity' => 'گزارش فعالیت کارمندان',
            'gateways.manage' => 'درگاه‌های پرداخت',
            'payments.pause' => 'قطع و وصل فوری پرداخت آنلاین (دکمه اضطراری داشبورد)',
            'site.maintenance' => 'بستن موقت سایت برای به‌روزرسانی',
            'staff.manage' => 'کارمندان و دسترسی‌ها',
            'staff.impersonate' => 'ورود به جای کارمند یا مشتری (برای بررسی)',
            'settings.manage' => 'تنظیمات فروشگاه (لوگو، ارسال، پیامک، تلگرام)',
            'backup.manage' => 'بکاپ و امنیت',
        ];
        foreach ($permissions as $code => $title) {
            Permission::updateOrCreate(['code' => $code], ['title' => $title]);
        }

        $roles = [
            'admin' => ['ادمین', array_keys($permissions)],
            'manager' => ['مدیریت', [
                'dashboard.view', 'reminders.manage', 'payments.pause', 'products.view', 'products.edit', 'products.edit_price', 'products.view_cost',
                'categories.manage', 'banners.manage', 'discounts.manage', 'used_items.manage', 'comments.moderate',
                'orders.view', 'orders.update', 'orders.cancel', 'orders.refund', 'carts.view',
                'customers.view', 'customers.edit', 'reports.sales', 'content.manage', 'staff.activity',
            ]],
            'accountant' => ['حسابدار', [
                'dashboard.view', 'products.view', 'products.view_cost', 'orders.view', 'orders.refund',
                'customers.view', 'reports.sales',
            ]],
            'operator' => ['اپراتور', [
                'dashboard.view', 'products.view', 'comments.moderate', 'orders.view', 'orders.update',
                'carts.view', 'customers.view', 'customers.edit',
            ]],
        ];
        // Roles are edited in the admin panel (نقش‌ها و سطح دسترسی), so re-running the seeder on a deploy
        // must not undo those edits: a role's default permissions are set only when it is first created.
        // The admin role always gets every permission (including ones added later).
        foreach ($roles as $code => [$title, $codes]) {
            $role = Role::firstOrCreate(['code' => $code], ['title' => $title]);
            if ($code === 'admin') {
                $role->permissions()->syncWithoutDetaching(Permission::pluck('id'));
            } elseif ($role->wasRecentlyCreated) {
                $role->permissions()->sync(Permission::whereIn('code', $codes)->pluck('id'));
            }
        }
    }
}
