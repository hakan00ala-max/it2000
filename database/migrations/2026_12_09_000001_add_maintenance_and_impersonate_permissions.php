<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Two new admin-only permissions: closing the site for an update (maintenance page) and
// signing in as another staff member or a customer to check what they see (view-only).
// Only the admin role gets them; they can be given to other roles later in «نقش‌ها و سطح دسترسی».
return new class extends Migration
{
    private const PERMS = [
        'site.maintenance' => 'بستن موقت سایت برای به‌روزرسانی',
        'staff.impersonate' => 'ورود به‌جای کارمند یا مشتری (فقط مشاهده)',
    ];

    public function up(): void
    {
        $admin = DB::table('roles')->where('code', 'admin')->value('id');
        foreach (self::PERMS as $code => $title) {
            $pid = DB::table('permissions')->where('code', $code)->value('id')
                ?? DB::table('permissions')->insertGetId(['code' => $code, 'title' => $title]);
            if ($admin) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $admin, 'permission_id' => $pid]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('code', array_keys(self::PERMS))->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
