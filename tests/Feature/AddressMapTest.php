<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Province/city dropdowns and the optional map pin on the address forms, carried to the order and the admin page. */
class AddressMapTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Product $product;
    private ShippingMethod $ship;

    protected function setUp(): void
    {
        parent::setUp();
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $this->product = Product::create(['name' => 'Monitor', 'slug' => 'monitor-24', 'category_id' => $cat->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $this->customer = Customer::create(['mobile' => '09121111111']);
        $this->ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
        $this->actingAs($this->customer, 'web');
    }

    private function form(array $over = []): array
    {
        return $over + [
            'address_id' => 'new', 'shipping_method_id' => $this->ship->id,
            'receiver_name' => 'علی', 'receiver_mobile' => '09123456789', 'province' => 'اصفهان', 'city' => 'کاشان',
            'address' => 'خیابان امیرکبیر، پلاک ۲', 'postal_code' => '۸۷۱۵۹۴۴۸۱۱', 'lat' => '33.9850000', 'lng' => '51.4100000',
        ];
    }

    private function checkout(array $form)
    {
        $this->post(route('cart.add', $this->product->id), ['qty' => 1]);

        return $this->from(route('checkout'))->post(route('checkout.store'), $form);
    }

    public function test_checkout_shows_dropdowns_and_map(): void
    {
        $this->post(route('cart.add', $this->product->id), ['qty' => 1]);
        $this->get(route('checkout'))->assertOk()
            ->assertSee('<select id="pv" name="province"', false)
            ->assertSee('<option value="خراسان رضوی"', false)
            ->assertSee('شهر دیگر…')
            ->assertSee('vendor/leaflet/leaflet.js', false)
            ->assertSee('js/address.js', false)
            ->assertSee('موقعیت من');
    }

    public function test_pin_and_region_are_saved_on_address_and_order(): void
    {
        $this->checkout($this->form())->assertRedirectContains('/payment/test/');

        $order = Order::firstOrFail();
        $this->assertSame(['اصفهان', 'کاشان', '8715944811'], [$order->ship_province, $order->ship_city, $order->ship_postal_code]);
        $this->assertEqualsWithDelta(33.985, (float) $order->ship_lat, 0.000001);
        $this->assertEqualsWithDelta(51.41, (float) $order->ship_lng, 0.000001);
        $a = $this->customer->addresses()->firstOrFail();
        $this->assertEqualsWithDelta(33.985, (float) $a->lat, 0.000001);
    }

    public function test_map_pin_is_optional(): void
    {
        $this->checkout($this->form(['lat' => '', 'lng' => '']))->assertRedirectContains('/payment/test/');
        $this->assertNull(Order::firstOrFail()->ship_lat);
    }

    public function test_city_must_belong_to_the_province(): void
    {
        $this->checkout($this->form(['city' => 'شیراz']))->assertSessionHasErrors('city');
        $this->checkout($this->form(['city' => 'شیراز']))->assertSessionHasErrors('city'); // Shiraz is in Fars, not Isfahan
        $this->checkout($this->form(['province' => 'Narnia']))->assertSessionHasErrors('province');
        $this->assertSame(0, Order::count());
    }

    public function test_other_city_needs_a_name(): void
    {
        $this->checkout($this->form(['city' => '__other', 'city_other' => '']))->assertSessionHasErrors('city_other');
        $this->checkout($this->form(['city' => '__other', 'city_other' => 'قمصر']))->assertRedirectContains('/payment/test/');
        $this->assertSame('قمصر', Order::firstOrFail()->ship_city);
    }

    public function test_bad_postal_code_and_pin_outside_iran_are_rejected(): void
    {
        $this->checkout($this->form(['postal_code' => '12345']))->assertSessionHasErrors('postal_code');
        $this->checkout($this->form(['lat' => '48.85', 'lng' => '2.35']))->assertSessionHasErrors(['lat', 'lng']);
        $this->checkout($this->form(['lng' => '']))->assertSessionHasErrors('lng');
        $this->assertSame(0, Order::count());
    }

    public function test_old_saved_address_with_free_text_city_still_works(): void
    {
        $a = $this->customer->addresses()->create(['receiver_name' => 'رضا', 'receiver_mobile' => '09120000000', 'province' => 'Tehran', 'city' => 'Tehran', 'address' => 'ونک']);
        $this->checkout(['address_id' => $a->id, 'shipping_method_id' => $this->ship->id])->assertRedirectContains('/payment/test/');
        $this->assertSame('Tehran', Order::firstOrFail()->ship_city);
    }

    public function test_account_address_book_uses_the_same_form(): void
    {
        $this->get(route('account.addresses'))->assertOk()->assertSee('<select id="ct" name="city"', false)->assertSee('موقعیت روی نقشه');
        $this->post(route('account.addresses.store'), $this->form())->assertSessionHasNoErrors();
        $this->post(route('account.addresses.store'), $this->form(['city' => 'تبریز']))->assertSessionHasErrors('city');
        $this->assertSame(1, $this->customer->addresses()->count());
        $this->get(route('account.addresses'))->assertSee('روی نقشه</a>', false);
    }

    public function test_admin_order_page_shows_the_pin_and_map_links(): void
    {
        $this->checkout($this->form());
        $order = Order::firstOrFail();

        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);

        $this->actingAsStaff($admin)->get(route('admin.orders.show', $order->id))->assertOk()
            ->assertSee('id="order-map"', false)
            ->assertSee('https://www.google.com/maps?q=33.985', false)
            ->assertSee('https://neshan.org/maps/@33.985', false);
    }

    public function test_geolocation_is_allowed_for_the_site_itself(): void
    {
        $this->get('/')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
    }
}
