<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Additive: permissions for the dashboard emergency buttons and "sign in as".
 * payments.pause -> admin + manager; site.maintenance and staff.impersonate -> admin only.
 * No table changes: the switches are stored in the settings table.
 */
return new class extends Migration {
    private const PERMS = [
        'payments.pause' => ['قطع و وصل فوری پرداخت آنلاین (دکمه اضطراری داشبورد)', ['admin', 'manager']],
        'site.maintenance' => ['بستن موقت سایت برای به‌روزرسانی', ['admin']],
        'staff.impersonate' => ['ورود به جای کارمند یا مشتری (برای بررسی)', ['admin']],
    ];

    public function up(): void
    {
        foreach (self::PERMS as $code => [$title, $roles]) {
            $pid = DB::table('permissions')->where('code', $code)->value('id')
                ?? DB::table('permissions')->insertGetId(['code' => $code, 'title' => $title]);
            foreach (DB::table('roles')->whereIn('code', $roles)->pluck('id') as $rid) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $rid, 'permission_id' => $pid]);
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
