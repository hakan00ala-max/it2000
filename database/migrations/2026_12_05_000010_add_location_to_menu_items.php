<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu items can now live in the header (main menu) or in the footer ("quick links").
 * Additive only: existing items stay in the header. Default footer links are added
 * once so the footer looks the same as before, minus "used items" (owner's request).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->string('location', 20)->default('header')->after('url')->index();
        });

        $now = now();
        foreach ([['تماس با ما', '/contact'], ['مجله', '/blog'], ['برندها', '/brands'], ['مجوزها و گواهینامه‌ها', '/licenses']] as $n => [$title, $url]) {
            if (! DB::table('menu_items')->where('location', 'footer')->where('url', $url)->exists()) {
                DB::table('menu_items')->insert(['title' => $title, 'url' => $url, 'location' => 'footer', 'is_visible' => true, 'sort_order' => $n + 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        DB::table('menu_items')->where('location', 'footer')->delete();
        Schema::table('menu_items', function (Blueprint $t) {
            $t->dropIndex(['location']);
            $t->dropColumn('location');
        });
    }
};
