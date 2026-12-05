<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Additive: stores the code discount on the order and adds the "discounts.manage" permission. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            // Toman taken off by the discount code (discount_total = sale discount + this)
            $t->unsignedBigInteger('coupon_amount')->default(0);
        });

        if (! DB::table('permissions')->where('code', 'discounts.manage')->exists()) {
            $pid = DB::table('permissions')->insertGetId(['code' => 'discounts.manage', 'title' => 'مدیریت کدهای تخفیف']);
            foreach (DB::table('roles')->whereIn('code', ['admin', 'manager'])->pluck('id') as $rid) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $rid, 'permission_id' => $pid]);
            }
        }
    }

    public function down(): void
    {
        $pid = DB::table('permissions')->where('code', 'discounts.manage')->value('id');
        if ($pid) {
            DB::table('role_permission')->where('permission_id', $pid)->delete();
            DB::table('permissions')->where('id', $pid)->delete();
        }
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('coupon_amount'));
    }
};
