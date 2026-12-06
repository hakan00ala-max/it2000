<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: creates the missing discount tables and adds indexes / unique
 * keys that protect data integrity. No existing column or row is changed or
 * removed. See docs/database.md.
 */
return new class extends Migration {
    public function up(): void
    {
        // ---- Discounts (coupon codes and automatic campaigns) ----
        Schema::create('discounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->nullable()->unique();   // null = automatic campaign, no code needed
            $t->string('title');
            $t->enum('type', ['percent', 'fixed'])->default('percent');
            $t->unsignedBigInteger('value');                 // percent (1..100) or Toman
            $t->unsignedBigInteger('max_discount_amount')->nullable(); // cap for percent discounts (Toman)
            $t->unsignedBigInteger('min_order_amount')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('usage_limit')->nullable();               // total uses
            $t->unsignedInteger('usage_limit_per_customer')->nullable();
            $t->unsignedInteger('used_count')->default(0);                // cached counter, source of truth is discount_usages
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('staff_users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['is_active', 'starts_at', 'ends_at']);
        });

        // what a discount applies to; no rows = whole cart
        Schema::create('discount_targets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('discount_id')->constrained()->cascadeOnDelete();
            $t->enum('target_type', ['product', 'category', 'brand']);
            $t->unsignedBigInteger('target_id');
            $t->unique(['discount_id', 'target_type', 'target_id']);
            $t->index(['target_type', 'target_id']);
        });

        // one row per order that used a discount (audit + usage limits)
        Schema::create('discount_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('discount_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount');               // Toman actually discounted
            $t->timestamp('created_at')->nullable();
            $t->unique(['discount_id', 'order_id']);        // a code counts once per order
            $t->index(['discount_id', 'customer_id']);
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('discount_id')->nullable()->constrained()->nullOnDelete();
            $t->string('discount_code', 50)->nullable(); // snapshot, survives discount deletion
        });

        // ---- Indexes for the storefront filters and admin reports ----
        Schema::table('products', function (Blueprint $t) {
            $t->index(['category_id', 'status'], 'products_category_status_idx');
            $t->index(['brand_id', 'status'], 'products_brand_status_idx');
            $t->index('price', 'products_price_idx');
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->index(['customer_id', 'created_at'], 'orders_customer_created_idx');
            $t->index(['payment_status', 'created_at'], 'orders_payment_created_idx');
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->index('product_id', 'order_items_product_idx');
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->index(['order_id', 'status'], 'payments_order_status_idx');
        });
        Schema::table('stock_movements', function (Blueprint $t) {
            $t->index('order_id', 'stock_movements_order_idx');
            $t->index(['product_id', 'created_at'], 'stock_movements_product_created_idx');
        });
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->index(['subject_type', 'subject_id'], 'audit_logs_subject_idx');
            $t->index('created_at', 'audit_logs_created_idx');
        });
        Schema::table('carts', function (Blueprint $t) {
            $t->index(['customer_id', 'status'], 'carts_customer_status_idx');
        });

        // ---- Unique keys against duplicates ----
        // Only added when current data is already clean, so the migration never fails
        // on a live database. If skipped, clean the duplicates first (docs/database.md).
        $this->uniqueIfClean('payments', ['gateway_id', 'authority'], 'payments_gateway_authority_unique');
        $this->uniqueIfClean('payments', ['gateway_id', 'ref_id'], 'payments_gateway_ref_unique');
        $this->uniqueIfClean('product_images', ['product_id', 'path'], 'product_images_product_path_unique');
        $this->uniqueIfClean('attribute_options', ['attribute_id', 'value'], 'attribute_options_attr_value_unique');
        $this->uniqueIfClean('brands', ['name'], 'brands_name_unique');
    }

    public function down(): void
    {
        $drops = [
            'brands' => ['brands_name_unique'],
            'attribute_options' => ['attribute_options_attr_value_unique'],
            'product_images' => ['product_images_product_path_unique'],
            'payments' => ['payments_gateway_ref_unique', 'payments_gateway_authority_unique'],
        ];
        foreach ($drops as $table => $names) {
            foreach ($names as $name) {
                if ($this->hasIndex($table, $name)) {
                    $this->keepForeignKeyIndex($table, $name);
                    Schema::table($table, fn (Blueprint $t) => $t->dropUnique($name));
                }
            }
        }

        $indexes = [
            'carts' => ['carts_customer_status_idx'],
            'audit_logs' => ['audit_logs_subject_idx', 'audit_logs_created_idx'],
            'stock_movements' => ['stock_movements_order_idx', 'stock_movements_product_created_idx'],
            'payments' => ['payments_order_status_idx'],
            'order_items' => ['order_items_product_idx'],
            'orders' => ['orders_customer_created_idx', 'orders_payment_created_idx'],
            'products' => ['products_category_status_idx', 'products_brand_status_idx', 'products_price_idx'],
        ];
        foreach ($indexes as $table => $names) {
            foreach ($names as $n) {
                $this->keepForeignKeyIndex($table, $n);
            }
            Schema::table($table, function (Blueprint $t) use ($names) {
                foreach ($names as $n) {
                    $t->dropIndex($n);
                }
            });
        }

        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('discount_id');
            $t->dropColumn('discount_code');
        });
        Schema::dropIfExists('discount_usages');
        Schema::dropIfExists('discount_targets');
        Schema::dropIfExists('discounts');
    }

    private function uniqueIfClean(string $table, array $cols, string $name): void
    {
        $dupes = DB::table($table)
            ->select($cols)
            ->whereNotNull(end($cols))
            ->groupBy($cols)
            ->havingRaw('COUNT(*) > 1')
            ->limit(1)
            ->exists();

        if ($dupes) {
            logger()->warning("Migration: unique key {$name} skipped, duplicate rows exist in {$table}.");

            return;
        }
        Schema::table($table, fn (Blueprint $t) => $t->unique($cols, $name));
    }

    /**
     * MySQL/MariaDB reuse an index we added as the index of a foreign key on its first
     * column and refuse to drop it. Give that column its own index first.
     */
    private function keepForeignKeyIndex(string $table, string $name): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        $indexes = collect(Schema::getIndexes($table));
        $first = $indexes->firstWhere('name', $name)['columns'][0] ?? null;
        $isForeign = collect(Schema::getForeignKeys($table))->contains(fn ($fk) => $fk['columns'] === [$first]);
        $covered = $indexes->contains(fn ($i) => $i['name'] !== $name && ($i['columns'][0] ?? null) === $first);
        if ($first && $isForeign && ! $covered) {
            Schema::table($table, fn (Blueprint $t) => $t->index($first));
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($i) => $i['name'] === $name);
    }
};
