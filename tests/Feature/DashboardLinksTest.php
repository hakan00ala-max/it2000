<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\StaffUser;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard cards open the list behind their number (filtered the same way), when the staff member may see it. */
class DashboardLinksTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-09 08:30:00', 'UTC'));
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function staff(string $role): StaffUser
    {
        return StaffUser::create(['name' => $role, 'mobile' => '0912000'.str_pad((string) (StaffUser::count() + 1), 4, '0', STR_PAD_LEFT),
            'password' => self::PW, 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function order(string $number, array $attr = []): Order
    {
        $c = Customer::firstOrCreate(['mobile' => '09121111111']);

        return Order::create($attr + [
            'customer_id' => $c->id, 'order_number' => $number, 'status' => 'paid', 'payment_status' => 'paid', 'grand_total' => 1_000_000,
            'ship_receiver_name' => 'علی', 'ship_receiver_mobile' => '09123456789', 'ship_province' => 'تهران', 'ship_city' => 'تهران',
            'ship_address' => 'ونک', 'paid_at' => now(),
        ]);
    }

    public function test_out_of_stock_card_opens_the_out_of_stock_products(): void
    {
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        Product::create(['name' => 'مانیتور تمام‌شده', 'slug' => 'm0', 'category_id' => $cat->id, 'price' => 1000, 'stock_quantity' => 0, 'status' => 'active']);
        Product::create(['name' => 'مانیتور موجود', 'slug' => 'm5', 'category_id' => $cat->id, 'price' => 1000, 'stock_quantity' => 9, 'status' => 'active']);
        $admin = $this->staff('admin');

        $link = route('admin.products.index', ['stock' => 'zero', 'status' => 'active']);
        $this->actingAsStaff($admin)->get('/admin')->assertOk()->assertSee('href="'.e($link).'"', false);
        $this->actingAsStaff($admin)->get($link)->assertOk()->assertSee('مانیتور تمام‌شده')->assertDontSee('مانیتور موجود');

        // a role without the products screen sees the number but no link
        $this->actingAsStaff($this->staff('accountant'))->get('/admin')->assertOk(); // accountant has products.view
        $role = Role::create(['code' => 'packer', 'title' => 'بسته‌بندی']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('code', ['dashboard.view'])->pluck('id'));
        $packer = StaffUser::create(['name' => 'p', 'mobile' => '09129999999', 'password' => self::PW, 'role_id' => $role->id, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
        $this->actingAsStaff($packer)->get('/admin')->assertOk()->assertSee('محصول ناموجود')
            ->assertDontSee(e($link), false)->assertDontSee(route('admin.orders.index', ['status' => 'open']));
    }

    public function test_to_process_card_lists_paid_reviewing_and_preparing_orders(): void
    {
        $this->order('A-PAID');
        $this->order('A-PREP', ['status' => 'preparing']);
        $this->order('A-SENT', ['status' => 'shipped']);
        $admin = $this->staff('admin');

        $link = route('admin.orders.index', ['status' => 'open']);
        $this->actingAsStaff($admin)->get('/admin')->assertSee('href="'.e($link).'"', false);
        $this->actingAsStaff($admin)->get($link)->assertOk()->assertSee('A-PAID')->assertSee('A-PREP')->assertDontSee('A-SENT');
    }

    public function test_kpi_cards_open_the_orders_counted_in_the_range(): void
    {
        $this->order('K-TODAY');
        $this->order('K-OLD', ['paid_at' => now()->subDays(3)]);
        $this->order('K-CANCEL', ['status' => 'canceled']);
        $this->order('K-UNPAID', ['payment_status' => 'unpaid', 'status' => 'pending_payment', 'paid_at' => null]);
        $admin = $this->staff('admin');

        $link = route('admin.orders.index', ['counted' => 1, 'range' => 'today']);
        $this->actingAsStaff($admin)->get('/admin')->assertSee('href="'.e($link).'"', false)->assertSee('href="#funnel"', false);
        $this->actingAsStaff($admin)->get($link)->assertOk()->assertSee('K-TODAY')->assertSee('نمایش همه سفارش‌ها')
            ->assertDontSee('K-OLD')->assertDontSee('K-CANCEL')->assertDontSee('K-UNPAID');

        $week = route('admin.orders.index', ['counted' => 1, 'range' => 'week']);
        $this->actingAsStaff($admin)->get('/admin?range=week')->assertSee('href="'.e($week).'"', false);
        $this->actingAsStaff($admin)->get($week)->assertSee('K-TODAY')->assertSee('K-OLD');
    }
}
