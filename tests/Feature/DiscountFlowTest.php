<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\DiscountTarget;
use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\StaffUser;
use App\Services\DiscountService;
use App\Services\Payment\PaymentService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Discount codes: cart and checkout as a customer, safe usage counting, and the admin screen. */
class DiscountFlowTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Product $monitor;   // 10,000,000 (brand ASUS)
    private Product $mouse;     // 1,000,000  (brand Logitech)
    private Brand $asus;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = Category::create(['name' => 'لوازم', 'slug' => 'gear']);
        $this->asus = Brand::create(['name' => 'ASUS', 'slug' => 'asus']);
        $logi = Brand::create(['name' => 'Logitech', 'slug' => 'logitech']);
        $this->monitor = Product::create(['name' => 'Monitor', 'slug' => 'monitor', 'category_id' => $cat->id, 'brand_id' => $this->asus->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $this->mouse = Product::create(['name' => 'Mouse', 'slug' => 'mouse', 'category_id' => $cat->id, 'brand_id' => $logi->id, 'price' => 1_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $this->customer = Customer::create(['mobile' => '09121111111']);
        ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
    }

    private function discount(array $a = []): Discount
    {
        return Discount::create($a + ['code' => 'YALDA', 'title' => 'یلدا', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
    }

    private function fillCart(): void
    {
        $this->actingAs($this->customer, 'web');
        $this->post(route('cart.add', $this->monitor->id), ['qty' => 1]);
        $this->post(route('cart.add', $this->mouse->id), ['qty' => 1]);
    }

    private function apply(string $code)
    {
        return $this->from(route('cart'))->post(route('cart.coupon'), ['code' => $code]);
    }

    private function cartSummary(): array
    {
        return $this->get(route('cart'))->assertOk()->viewData('s');
    }

    private function checkout(): Order
    {
        $this->post(route('checkout.store'), [
            'shipping_method_id' => ShippingMethod::first()->id,
            'receiver_name' => 'حسن', 'receiver_mobile' => '09121111111', 'province' => 'تهران', 'city' => 'تهران', 'address' => 'خیابان آزادی',
        ]);

        return Order::latest('id')->firstOrFail();
    }

    private function pay(Order $order): void
    {
        $p = Payment::where('order_id', $order->id)->latest('id')->firstOrFail();
        app(PaymentService::class)->handleCallback('test', ['authority' => $p->authority, 'status' => 'OK']);
    }

    // ---------------- customer side ----------------

    public function test_valid_code_reduces_the_payable_amount(): void
    {
        $this->discount();
        $this->fillCart();
        $this->apply('yalda')->assertSessionHasNoErrors();   // lower case works

        $s = $this->cartSummary();
        $this->assertSame(1_100_000, $s['coupon']['amount']);
        $this->assertSame(9_900_000, $s['grand']);
        $this->get(route('checkout'))->assertOk()->assertSee('YALDA')->assertSee('حذف کد');
    }

    public function test_persian_digits_in_code_are_accepted(): void
    {
        $this->discount(['code' => 'OFF50']);
        $this->fillCart();
        $this->apply('off۵۰')->assertSessionHasNoErrors();
    }

    public function test_code_can_be_removed(): void
    {
        $this->discount();
        $this->fillCart();
        $this->apply('YALDA');
        $this->post(route('cart.coupon.remove'));
        $this->assertSame(11_000_000, $this->cartSummary()['grand']);
    }

    public function test_rejected_codes_show_a_clear_message(): void
    {
        $this->fillCart();
        $this->discount(['code' => 'OLD', 'ends_at' => now()->subDay()]);
        $this->discount(['code' => 'SOON', 'starts_at' => now()->addDay()]);
        $this->discount(['code' => 'OFF', 'is_active' => false]);
        $this->discount(['code' => 'FULL', 'usage_limit' => 2, 'used_count' => 2]);
        $this->discount(['code' => 'BIG', 'min_order_amount' => 20_000_000]);

        $this->apply('NOPE')->assertSessionHasErrors(['code' => 'کد تخفیف معتبر نیست.']);
        $this->apply('OFF')->assertSessionHasErrors(['code' => 'کد تخفیف معتبر نیست.']);
        $this->apply('OLD')->assertSessionHasErrors(['code' => 'مهلت استفاده از این کد تخفیف تمام شده است.']);
        $this->apply('SOON')->assertSessionHasErrors(['code' => 'این کد تخفیف هنوز فعال نشده است.']);
        $this->apply('FULL')->assertSessionHasErrors(['code' => 'ظرفیت استفاده از این کد تخفیف تمام شده است.']);
        $this->apply('BIG')->assertSessionHasErrors('code');
        $this->assertNull(session('discount_code'));
    }

    public function test_percent_cap_and_fixed_amount(): void
    {
        $this->discount(['code' => 'CAP', 'value' => 50, 'max_discount_amount' => 300_000]);
        $this->discount(['code' => 'FIX', 'type' => 'fixed', 'value' => 250_000]);
        $this->fillCart();
        $this->apply('CAP');
        $this->assertSame(300_000, $this->cartSummary()['coupon']['amount']);
        $this->apply('FIX');
        $this->assertSame(250_000, $this->cartSummary()['coupon']['amount']);
    }

    public function test_brand_target_only_discounts_that_brand(): void
    {
        $d = $this->discount(['value' => 10]);
        DiscountTarget::create(['discount_id' => $d->id, 'target_type' => 'brand', 'target_id' => $this->asus->id]);
        $this->fillCart();
        $this->apply('YALDA');
        $this->assertSame(1_000_000, $this->cartSummary()['coupon']['amount']); // 10% of the monitor only
    }

    public function test_code_never_takes_the_order_below_the_gateway_minimum(): void
    {
        $this->discount(['type' => 'fixed', 'value' => 50_000_000]);
        $this->fillCart();
        $this->apply('YALDA');
        $this->assertSame(DiscountService::MIN_PAYABLE, $this->cartSummary()['grand']);
    }

    public function test_checkout_saves_the_discount_on_the_order(): void
    {
        $this->discount();
        $this->fillCart();
        $this->apply('YALDA');
        $order = $this->checkout();

        $this->assertSame('YALDA', $order->discount_code);
        $this->assertSame(1_100_000, $order->coupon_amount);
        $this->assertSame(9_900_000, $order->grand_total);
        $this->assertSame(1_100_000, $order->discount_total);
        $this->assertSame(9_900_000, (int) Payment::where('order_id', $order->id)->value('amount_toman'));
        $this->assertNull(session('discount_code'));
    }

    public function test_code_that_expired_before_checkout_blocks_the_order(): void
    {
        $d = $this->discount();
        $this->fillCart();
        $this->apply('YALDA');
        $d->update(['ends_at' => now()->subMinute()]);
        $this->post(route('checkout.store'), ['shipping_method_id' => ShippingMethod::first()->id,
            'receiver_name' => 'حسن', 'receiver_mobile' => '09121111111', 'province' => 'تهران', 'city' => 'تهران', 'address' => 'x'])
            ->assertRedirect(route('cart'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    // ---------------- usage counting ----------------

    public function test_unpaid_order_does_not_use_the_code(): void
    {
        $d = $this->discount(['usage_limit' => 1]);
        $this->fillCart();
        $this->apply('YALDA');
        $this->checkout();
        $this->assertSame(0, $d->fresh()->used_count);
        $this->assertSame(0, DiscountUsage::count());
    }

    public function test_paid_order_counts_once_even_if_the_bank_calls_back_twice(): void
    {
        $d = $this->discount();
        $this->fillCart();
        $this->apply('YALDA');
        $order = $this->checkout();
        $this->pay($order);
        $this->pay($order);
        app(DiscountService::class)->recordUse($order->fresh()); // a third, direct call

        $this->assertSame(1, $d->fresh()->used_count);
        $this->assertSame(1, DiscountUsage::where('order_id', $order->id)->count());
        $this->assertSame(1_100_000, DiscountUsage::first()->amount);
    }

    public function test_one_time_code_cannot_be_used_again_by_the_same_customer(): void
    {
        $this->discount(['usage_limit_per_customer' => 1]);
        $this->fillCart();
        $this->apply('YALDA');
        $this->pay($this->checkout());

        $this->fillCart();
        $this->apply('YALDA')->assertSessionHasErrors(['code' => 'شما قبلاً از این کد تخفیف استفاده کرده‌اید.']);
    }

    public function test_two_paid_orders_over_the_limit_are_flagged_for_staff(): void
    {
        $d = $this->discount(['usage_limit' => 1]);
        $this->fillCart();
        $this->apply('YALDA');
        $first = $this->checkout();
        $this->fillCart();
        $this->apply('YALDA');
        $second = $this->checkout();      // placed before the first one was paid

        $this->pay($first);
        $this->pay($second);
        $this->assertSame(2, $d->fresh()->used_count);
        $this->assertTrue($second->notes()->where('note', 'like', '%بیش از سقف%')->exists());
        $this->assertFalse($first->notes()->where('note', 'like', '%بیش از سقف%')->exists());
    }

    public function test_canceling_a_paid_order_gives_the_use_back(): void
    {
        $d = $this->discount(['usage_limit' => 1]);
        $this->fillCart();
        $this->apply('YALDA');
        $order = $this->checkout();
        $this->pay($order);
        app(DiscountService::class)->releaseUse($order);

        $this->assertSame(0, $d->fresh()->used_count);
        $this->assertSame(0, DiscountUsage::count());
    }

    // ---------------- admin panel ----------------

    private function staff(string $role): StaffUser
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);

        return StaffUser::create(['name' => 'x', 'mobile' => '0912000000'.($role === 'admin' ? 1 : 2), 'password' => 'Str0ng-Passw0rd-x', 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active']);
    }

    private function form(array $a = []): array
    {
        return $a + ['code' => 'nowruz-1405', 'title' => 'نوروز', 'type' => 'percent', 'value' => 15, 'is_active' => 1,
            'target_brands' => [$this->asus->id], 'target_products' => (string) $this->mouse->id];
    }

    public function test_admin_can_create_discount_with_targets_and_it_is_logged(): void
    {
        $this->actingAs($this->staff('admin'), 'staff');
        $this->get(route('admin.discounts.index'))->assertOk();
        $this->get(route('admin.discounts.create'))->assertOk()->assertSee('ASUS');
        $this->post(route('admin.discounts.store'), $this->form())->assertRedirect(route('admin.discounts.index'));

        $d = Discount::firstOrFail();
        $this->assertSame('NOWRUZ-1405', $d->code);
        $this->assertSame(2, $d->targets()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.discounts.create', 'subject_id' => $d->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.discounts.targets', 'subject_id' => $d->id]);

        $this->post(route('admin.discounts.toggle', $d->id));
        $this->assertFalse($d->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.discounts.toggle', 'subject_id' => $d->id]);
    }

    public function test_admin_form_rejects_bad_values(): void
    {
        $this->actingAs($this->staff('admin'), 'staff');
        $this->from(route('admin.discounts.create'))->post(route('admin.discounts.store'), $this->form(['value' => 150]))->assertSessionHasErrors('value');
        $this->from(route('admin.discounts.create'))->post(route('admin.discounts.store'), $this->form(['code' => 'کد فارسی']))->assertSessionHasErrors('code');
        $this->from(route('admin.discounts.create'))->post(route('admin.discounts.store'), $this->form(['target_products' => '99999']))->assertSessionHasErrors('target_products');
        $this->discount(['code' => 'NOWRUZ-1405']);
        $this->from(route('admin.discounts.create'))->post(route('admin.discounts.store'), $this->form())->assertSessionHasErrors('code');
        $this->assertSame(1, Discount::count());
    }

    public function test_staff_without_permission_cannot_manage_discounts(): void
    {
        $this->actingAs($this->staff('operator'), 'staff');
        $this->get(route('admin.discounts.index'))->assertForbidden();
        $this->post(route('admin.discounts.store'), $this->form())->assertForbidden();
        $this->assertSame(0, Discount::count());
    }
}
