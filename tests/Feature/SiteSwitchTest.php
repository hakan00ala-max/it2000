<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\StaffUser;
use App\Support\SiteSwitch;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Dashboard emergency button: pause online payments. */
class SiteSwitchTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function staff(string $role): StaffUser
    {
        return StaffUser::create(['name' => 'کارمند '.$role, 'mobile' => '0912000'.str_pad((string) (StaffUser::count() + 1), 4, '0', STR_PAD_LEFT),
            'password' => self::PW, 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function shop(): array
    {
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $p = Product::create(['name' => 'Monitor', 'slug' => 'monitor-24', 'category_id' => $cat->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);

        return [$p, $ship, Customer::create(['mobile' => '09121111111'])];
    }

    private function form(ShippingMethod $ship): array
    {
        return ['address_id' => 'new', 'shipping_method_id' => $ship->id, 'receiver_name' => 'علی', 'receiver_mobile' => '09123456789',
            'province' => 'تهران', 'city' => 'تهران', 'address' => 'خیابان آزادی، پلاک ۱', 'postal_code' => ''];
    }

    public function test_buttons_follow_permissions(): void
    {
        $this->actingAsStaff($this->staff('admin'))->get(route('staff.dashboard'))->assertOk()
            ->assertSee('توقف فوری پرداخت')->assertSee('بستن موقت سایت');
        $this->actingAsStaff($this->staff('manager'))->get(route('staff.dashboard'))->assertOk()
            ->assertSee('توقف فوری پرداخت')->assertDontSee('بستن موقت سایت');
        $this->actingAsStaff($this->staff('operator'))->get(route('staff.dashboard'))->assertOk()
            ->assertDontSee('توقف فوری پرداخت')->assertDontSee('بستن موقت سایت');
    }

    public function test_only_allowed_roles_can_flip_the_switches(): void
    {
        $this->actingAsStaff($this->staff('operator'))->post(route('admin.switch.payments'), ['action' => 'pause'])->assertForbidden();
        $this->actingAsStaff($this->staff('accountant'))->post(route('admin.switch.payments'), ['action' => 'pause'])->assertForbidden();
        $this->assertNull(SiteSwitch::paymentsPaused());
    }

    public function test_pausing_payments_stops_checkout_and_is_logged(): void
    {
        [$p, $ship, $customer] = $this->shop();
        $manager = $this->staff('manager');
        $this->actingAsStaff($manager)->from(route('staff.dashboard'))
            ->post(route('admin.switch.payments'), ['action' => 'pause', 'reason' => 'قطعی درگاه'])->assertRedirect(route('staff.dashboard'));

        $this->assertSame($manager->id, SiteSwitch::paymentsPaused()['by']);
        $log = DB::table('audit_logs')->where('action', 'payments_paused')->first();
        $this->assertSame($manager->id, (int) $log->staff_id);
        $this->assertStringContainsString('قطعی درگاه', $log->new_values);
        $this->get(route('staff.dashboard'))->assertSee('پرداخت آنلاین متوقف است')->assertSee('فعال‌سازی دوباره پرداخت');

        // the customer sees a clear message and cannot pay
        auth('staff')->logout();
        $this->actingAs($customer, 'web');
        $this->post(route('cart.add', $p->id), ['qty' => 1]);
        $this->get(route('cart'))->assertSee('پرداخت آنلاین موقتاً متوقف است');
        $this->get(route('checkout'))->assertOk()->assertSee('پرداخت آنلاین موقتاً متوقف است')->assertSee('پرداخت موقتاً غیرفعال است');
        $this->post(route('checkout.store'), $this->form($ship))->assertRedirect(route('checkout'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_unpaid_orders_cannot_be_paid_while_paused_but_bank_returns_still_finish(): void
    {
        [$p, $ship, $customer] = $this->shop();
        $this->actingAs($customer, 'web');
        $this->post(route('cart.add', $p->id), ['qty' => 1]);
        $this->post(route('checkout.store'), $this->form($ship))->assertRedirectContains('/payment/test/');
        $order = Order::firstOrFail();

        // the customer is on the bank page when payments are paused
        SiteSwitch::pausePayments($this->staff('admin'), null);
        $this->post(route('account.orders.pay', $order->order_number))->assertSessionHas('error', SiteSwitch::paymentsPausedText());
        $this->get(route('account.orders.show', $order->order_number))->assertSee('پرداخت آنلاین موقتاً متوقف است')->assertDontSee('پرداخت سفارش</button>', false);
        $this->assertSame(1, Payment::count());

        $authority = Payment::where('order_id', $order->id)->value('authority');
        $this->get(route('payment.callback', ['code' => 'test', 'authority' => $authority, 'status' => 'OK']));
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_resume_payments(): void
    {
        $admin = $this->staff('admin');
        SiteSwitch::pausePayments($admin, 'x');
        $this->actingAsStaff($admin)->post(route('admin.switch.payments'), ['action' => 'resume'])->assertRedirect();
        $this->assertNull(SiteSwitch::paymentsPaused());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'payments_resumed')->exists());
    }

    public function test_payments_pause_permission_roles(): void
    {
        $has = fn (string $role, string $perm) => Role::where('code', $role)->first()->permissions->contains('code', $perm);
        $this->assertTrue($has('admin', 'payments.pause'));
        $this->assertTrue($has('manager', 'payments.pause'));
        $this->assertFalse($has('operator', 'payments.pause'));
        $this->assertFalse($has('accountant', 'payments.pause'));
    }
}
