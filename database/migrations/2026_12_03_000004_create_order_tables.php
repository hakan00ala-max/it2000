<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // shipping methods are managed (add / remove) from the admin panel
        Schema::create('shipping_methods', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('title');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('carts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('session_token')->index();
            $t->timestamp('last_activity_at')->nullable();
            $t->enum('status', ['active', 'converted', 'abandoned'])->default('active');
            $t->enum('followup_status', ['none', 'followed_up', 'purchased'])->default('none');
            $t->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('quantity')->default(1);
            $t->unique(['cart_id', 'product_id']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_number')->unique();
            $t->foreignId('customer_id')->constrained();
            $t->enum('status', ['pending_payment', 'paid', 'reviewing', 'preparing', 'ready_to_ship', 'shipped', 'ready_for_pickup', 'delivered', 'canceled', 'refunded'])->default('pending_payment');
            $t->enum('payment_status', ['unpaid', 'paid', 'failed', 'refunded'])->default('unpaid');
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('discount_total')->default(0);
            $t->unsignedBigInteger('tax_total')->default(0);
            $t->unsignedBigInteger('grand_total')->default(0); // shipping is post-paid, never included
            $t->foreignId('shipping_method_id')->nullable()->constrained()->nullOnDelete();
            $t->string('ship_receiver_name');
            $t->string('ship_receiver_mobile', 11);
            $t->string('ship_province');
            $t->string('ship_city');
            $t->text('ship_address');
            $t->string('ship_postal_code', 10)->nullable();
            $t->foreignId('assigned_staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->text('customer_note')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->unsignedBigInteger('unit_price');
            $t->unsignedBigInteger('unit_sale_price')->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('line_total');
        });

        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_status')->nullable();
            $t->string('to_status');
            $t->foreignId('staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('order_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->text('note');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('method_id')->nullable()->constrained('shipping_methods')->nullOnDelete();
            $t->enum('status', ['preparing', 'shipped', 'ready_for_pickup', 'delivered'])->default('preparing');
            $t->string('tracking_code')->nullable();
            $t->string('courier_name')->nullable();
            $t->string('courier_mobile', 11)->nullable();
            $t->text('shipping_note')->nullable();
            $t->string('pickup_receiver_name')->nullable();
            $t->timestamp('pickup_at')->nullable();
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_gateways', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('title');
            $t->boolean('is_active')->default(false);
            $t->boolean('is_default')->default(false);
            $t->text('credentials')->nullable(); // encrypted cast in the model
            $t->unsignedInteger('sort_order')->default(0);
            $t->string('last_check_status')->nullable();
            $t->timestamp('last_check_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('gateway_id')->constrained('payment_gateways');
            $t->unsignedBigInteger('amount_toman');
            $t->unsignedBigInteger('amount_sent_to_gateway');
            $t->enum('status', ['initiated', 'success', 'failed'])->default('initiated');
            $t->string('ref_id')->nullable();
            $t->string('tracking_code')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('payment_errors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
            $t->string('error_code')->nullable();
            $t->string('message');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount');
            $t->string('reason');
            $t->enum('status', ['requested', 'done'])->default('requested');
            $t->foreignId('staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['refunds', 'payment_errors', 'payments', 'payment_gateways', 'shipments', 'order_notes', 'order_status_histories', 'order_items', 'orders', 'cart_items', 'carts', 'shipping_methods'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
