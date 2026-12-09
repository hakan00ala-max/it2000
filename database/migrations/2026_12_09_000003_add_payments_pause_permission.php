<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Additive: "payments.pause" for the dashboard emergency payment button (admin + manager). No table changes. */
return new class extends Migration {
    public function up(): void
    {
        $pid = DB::table('permissions')->where('code', 'payments.pause')->value('id')
            ?? DB::table('permissions')->insertGetId(['code' => 'payments.pause', 'title' => 'قطع و وصل فوری پرداخت آنلاین (دکمه اضطراری داشبورد)']);
        foreach (DB::table('roles')->whereIn('code', ['admin', 'manager'])->pluck('id') as $rid) {
            DB::table('role_permission')->insertOrIgnore(['role_id' => $rid, 'permission_id' => $pid]);
        }
    }

    public function down(): void
    {
        $pid = DB::table('permissions')->where('code', 'payments.pause')->value('id');
        if ($pid) {
            DB::table('role_permission')->where('permission_id', $pid)->delete();
            DB::table('permissions')->where('id', $pid)->delete();
        }
    }
};
