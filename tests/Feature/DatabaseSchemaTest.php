<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_exist(): void
    {
        // requested name => table that holds it (docs/database.md)
        $tables = [
            'Users' => 'customers', 'Products' => 'products', 'Categories' => 'categories', 'Brands' => 'brands',
            'Product Specifications' => 'product_attribute_values', 'Product Images' => 'product_images',
            'Orders' => 'orders', 'Order Items' => 'order_items', 'Payments' => 'payments',
            'Discounts' => 'discounts', 'Shipping' => 'shipments', 'Inventory' => 'stock_movements',
            'Admin Users' => 'staff_users', 'Roles' => 'roles', 'Permissions' => 'permissions',
            'Activity Logs' => 'audit_logs',
        ];
        foreach ($tables as $label => $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table for {$label}: {$table}");
        }
    }

    private function order(): Order
    {
        $c = Customer::create(['mobile' => '09120000000']);

        return Order::create([
            'order_number' => 'T-1', 'customer_id' => $c->id, 'ship_receiver_name' => 'x', 'ship_receiver_mobile' => '09120000000',
            'ship_province' => 'x', 'ship_city' => 'x', 'ship_address' => 'x',
        ]);
    }

    public function test_discount_code_is_unique(): void
    {
        Discount::create(['code' => 'YALDA', 'title' => 'a', 'type' => 'percent', 'value' => 10]);
        $this->expectException(QueryException::class);
        Discount::create(['code' => 'YALDA', 'title' => 'b', 'type' => 'percent', 'value' => 20]);
    }

    public function test_discount_counts_once_per_order(): void
    {
        $o = $this->order();
        $d = Discount::create(['code' => 'X', 'title' => 'a', 'type' => 'fixed', 'value' => 1000]);
        DiscountUsage::create(['discount_id' => $d->id, 'order_id' => $o->id, 'amount' => 1000]);
        $this->expectException(QueryException::class);
        DiscountUsage::create(['discount_id' => $d->id, 'order_id' => $o->id, 'amount' => 1000]);
    }

    public function test_discount_amount_respects_cap_and_minimum(): void
    {
        $d = new Discount(['type' => 'percent', 'value' => 20, 'max_discount_amount' => 50000, 'min_order_amount' => 100000]);
        $this->assertSame(0, $d->amountFor(90000));
        $this->assertSame(40000, $d->amountFor(200000));
        $this->assertSame(50000, $d->amountFor(1000000));
        $fixed = new Discount(['type' => 'fixed', 'value' => 70000]);
        $this->assertSame(30000, $fixed->amountFor(30000));
    }

    public function test_same_gateway_authority_cannot_be_saved_twice(): void
    {
        $o = $this->order();
        $gw = DB::table('payment_gateways')->insertGetId(['code' => 'test_gw', 'title' => 't']);
        $row = ['order_id' => $o->id, 'gateway_id' => $gw, 'amount_toman' => 1, 'amount_sent_to_gateway' => 10, 'authority' => 'A1'];
        DB::table('payments')->insert($row);
        $this->expectException(QueryException::class);
        DB::table('payments')->insert($row);
    }

    public function test_migration_rolls_back_and_reapplies(): void
    {
        // roll back everything from the discounts migration onwards (later migrations are added over time)
        $steps = collect(glob(database_path('migrations/*.php')))->filter(fn ($f) => basename($f) >= '2026_12_05_000008')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('discounts'));
        $this->assertFalse(Schema::hasColumn('orders', 'coupon_amount'));
        $this->assertFalse(Schema::hasColumn('orders', 'discount_id'));
        $this->artisan('migrate')->assertExitCode(0);
        $this->assertTrue(Schema::hasTable('discounts'));
        $this->assertTrue(Schema::hasColumn('orders', 'coupon_amount'));
    }
}
