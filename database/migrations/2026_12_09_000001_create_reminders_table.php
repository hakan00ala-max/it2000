<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Additive: reminders for upcoming shop tasks (hosting, eNamad, domain renewals...) and the "reminders.manage" permission. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('kind', 20)->default('other');
            $t->date('due_on');
            $t->string('repeat', 10)->default('none'); // none | monthly | yearly
            $t->unsignedSmallInteger('warn_days')->default(14);
            $t->text('description')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->timestamps();
            $t->index(['done_at', 'due_on']);
        });

        if (! DB::table('permissions')->where('code', 'reminders.manage')->exists()) {
            $pid = DB::table('permissions')->insertGetId(['code' => 'reminders.manage', 'title' => 'یادآورها (تمدید هاست، دامنه، اینماد و...)']);
            foreach (DB::table('roles')->whereIn('code', ['admin', 'manager'])->pluck('id') as $rid) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $rid, 'permission_id' => $pid]);
            }
        }
    }

    public function down(): void
    {
        $pid = DB::table('permissions')->where('code', 'reminders.manage')->value('id');
        if ($pid) {
            DB::table('role_permission')->where('permission_id', $pid)->delete();
            DB::table('permissions')->where('id', $pid)->delete();
        }
        Schema::dropIfExists('reminders');
    }
};
