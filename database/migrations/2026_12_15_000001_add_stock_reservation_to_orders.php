<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock reservation while the customer is at the bank.
 *
 * - stock_reserved_until: while this time is in the future and the order is still pending_payment,
 *   its items are held back from other customers (sellable = stock_quantity - active reservations).
 *   Expiry needs no cron: an old time simply stops counting. NULL = nothing reserved.
 * - payment_issue: set when a verified payment could not be turned into a normal paid order
 *   (order canceled/expired before the payment arrived, not enough stock, or a second payment
 *   for an order that was already paid). Staff see it on the order page and refund from there.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('stock_reserved_until')->nullable()->after('paid_at');
            $t->string('payment_issue', 30)->nullable()->after('stock_reserved_until');
            $t->index(['status', 'stock_reserved_until']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['status', 'stock_reserved_until']);
            $t->dropColumn(['stock_reserved_until', 'payment_issue']);
        });
    }
};
