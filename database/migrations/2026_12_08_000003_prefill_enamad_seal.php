<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// eNamad trust seal for it2000.ir (the id/Code from the snippet eNamad issued; both are public, they appear on every page).
// Only fills empty settings, so a seal already entered in the admin panel is never overwritten.
// Staff can change or remove it later in Admin > Settings > «نماد اعتماد الکترونیکی».
return new class extends Migration
{
    private const VALUES = ['enamad_id' => '9160431', 'enamad_code' => 'ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh'];

    public function up(): void
    {
        $existing = DB::table('settings')->whereIn('key', array_keys(self::VALUES))->pluck('value', 'key');
        if (filled($existing['enamad_id'] ?? null) || filled($existing['enamad_code'] ?? null)) {
            return;
        }
        foreach (self::VALUES as $k => $v) {
            DB::table('settings')->updateOrInsert(['key' => $k], ['value' => $v, 'group' => 'trust', 'is_encrypted' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        Cache::forget('settings.plain');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_keys(self::VALUES))->delete();
        Cache::forget('settings.plain');
    }
};
