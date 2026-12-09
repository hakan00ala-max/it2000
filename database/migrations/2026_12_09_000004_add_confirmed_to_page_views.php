<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A page view now counts only after the page itself confirms it from a real browser (a small script
 * posts back a one-time code). Bots and scanners that just download pages never confirm.
 * Rows from before this change stay unconfirmed, so they are no longer counted.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $t) {
            $t->string('beacon', 24)->nullable()->index();
            $t->boolean('confirmed')->default(false);
            $t->index(['confirmed', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $t) {
            $t->dropIndex(['confirmed', 'created_at']);
            $t->dropIndex(['beacon']);
            $t->dropColumn(['beacon', 'confirmed']);
        });
    }
};
