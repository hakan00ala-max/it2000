<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Optional map pin picked by the customer on the address form (null for old addresses).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $t) {
            $t->decimal('lat', 10, 7)->nullable()->after('postal_code');
            $t->decimal('lng', 10, 7)->nullable()->after('lat');
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->decimal('ship_lat', 10, 7)->nullable()->after('ship_postal_code');
            $t->decimal('ship_lng', 10, 7)->nullable()->after('ship_lat');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['ship_lat', 'ship_lng']));
        Schema::table('addresses', fn (Blueprint $t) => $t->dropColumn(['lat', 'lng']));
    }
};
