<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->string('authority')->nullable()->index();
            $t->string('card_pan_masked')->nullable();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('paid_at')->nullable();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->boolean('is_featured')->default(false);
        });
        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('mobile', 11);
            $t->text('message');
            $t->boolean('is_read')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('is_featured'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('paid_at'));
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn(['authority', 'card_pan_masked']));
    }
};
