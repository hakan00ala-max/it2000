<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('logo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('show_in_menu')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('sku')->nullable()->unique();
            $t->text('short_description')->nullable();
            $t->longText('description')->nullable();
            $t->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $t->boolean('is_sellable')->default(true);
            // all money values: integer Toman
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedBigInteger('cost_price')->nullable();
            $t->unsignedBigInteger('sale_price')->nullable();
            $t->timestamp('sale_starts_at')->nullable();
            $t->timestamp('sale_ends_at')->nullable();
            $t->boolean('show_sale_timer')->default(false);
            $t->integer('stock_quantity')->default(0);
            $t->integer('low_stock_threshold')->nullable();
            // warranty
            $t->unsignedSmallInteger('warranty_months')->nullable();
            $t->string('warranty_provider')->nullable();
            $t->text('warranty_terms')->nullable();
            // customer interaction
            $t->boolean('allow_share')->default(true);
            $t->boolean('allow_comments')->default(true);
            $t->unsignedInteger('view_count')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['status', 'is_sellable']);
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('alt')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_main')->default(false);
        });

        Schema::create('attributes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->enum('type', ['text', 'number', 'select'])->default('select');
            $t->boolean('is_filterable')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
        });

        // allowed values of select attributes (e.g. sizes 24/27/32) - extendable from admin
        Schema::create('attribute_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $t->string('value');
            $t->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('product_attribute_values', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $t->string('value');
            $t->primary(['product_id', 'attribute_id']);
        });

        Schema::create('product_related', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $t->enum('type', ['similar', 'related'])->default('similar');
            $t->primary(['product_id', 'related_product_id']);
        });

        Schema::create('price_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('old_price');
            $t->unsignedBigInteger('new_price');
            $t->unsignedBigInteger('old_sale_price')->nullable();
            $t->unsignedBigInteger('new_sale_price')->nullable();
            $t->decimal('change_percent', 6, 2)->default(0);
            $t->foreignId('changed_by')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->string('reason')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->integer('change');
            $t->integer('quantity_after');
            $t->enum('reason', ['order', 'manual', 'return', 'import']);
            $t->unsignedBigInteger('order_id')->nullable();
            $t->foreignId('staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['stock_movements', 'price_histories', 'product_related', 'product_attribute_values', 'attribute_options', 'attributes', 'product_images', 'products', 'categories', 'brands'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
