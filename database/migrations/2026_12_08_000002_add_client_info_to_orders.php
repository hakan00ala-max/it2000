<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The customer's IP and device/browser/visit details at the moment the order was placed (admin-only).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('client_ip', 45)->nullable()->after('customer_note');
            $t->json('client_info')->nullable()->after('client_ip');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['client_ip', 'client_info']));
    }
};
