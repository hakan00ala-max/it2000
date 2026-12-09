<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\StaffUser;
use App\Support\UserAgent;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The customer's device, OS, browser, IP and visit source are kept on the order and shown to staff only. */
class OrderClientInfoTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1';
    private const ANDROID = 'Mozilla/5.0 (Linux; Android 13; SM-A536E Build/TP1A.220624.014) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36';
    private const ANDROID_REDUCED = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
    private const WIN_EDGE = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';
    private const MAC_FIREFOX = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14.5; rv:128.0) Gecko/20100101 Firefox/128.0';
    private const IPAD = 'Mozilla/5.0 (iPad; CPU OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/120.0.6099.119 Mobile/15E148 Safari/604.1';

    public function test_user_agent_parser(): void
    {
        $this->assertSame(['device' => 'mobile', 'os' => 'iOS 17.4.1', 'browser' => 'Safari 17.4', 'model' => 'iPhone'], UserAgent::parse(self::IPHONE));
        $this->assertSame(['device' => 'mobile', 'os' => 'Android 13', 'browser' => 'Chrome 120', 'model' => 'SM-A536E'], UserAgent::parse(self::ANDROID));
        $this->assertSame(['device' => 'mobile', 'os' => 'Android 10', 'browser' => 'Chrome 131', 'model' => null], UserAgent::parse(self::ANDROID_REDUCED));
        $this->assertSame(['device' => 'desktop', 'os' => 'Windows 10/11', 'browser' => 'Edge 131', 'model' => null], UserAgent::parse(self::WIN_EDGE));
        $this->assertSame(['device' => 'desktop', 'os' => 'macOS 14.5', 'browser' => 'Firefox 128', 'model' => null], UserAgent::parse(self::MAC_FIREFOX));
        $this->assertSame(['device' => 'tablet', 'os' => 'iPadOS 16.6', 'browser' => 'Chrome 120', 'model' => 'iPad'], UserAgent::parse(self::IPAD));
        $this->assertSame('bot', UserAgent::device('Googlebot/2.1 (+http://www.google.com/bot.html)'));
        $this->assertNull(UserAgent::device(''));
    }

    private function placeOrder(array $headers, array $extra = []): Order
    {
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $p = Product::create(['name' => 'Monitor', 'slug' => 'monitor-24', 'category_id' => $cat->id, 'price' => 10_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
        $this->actingAs(Customer::create(['mobile' => '09121111111']), 'web');

        $this->withHeaders($headers)->withServerVariables(['REMOTE_ADDR' => '5.160.10.20'])->withCookie('vt', 'visitor-token-1');
        // first visit comes from a Google search with a campaign tag
        $this->get('/?utm_source=instagram&utm_campaign=yalda', ['Referer' => 'https://www.google.com/search?q=it2000'])->assertOk();
        $this->get('/');
        \App\Models\PageView::query()->update(['confirmed' => true]); // the browser script confirmed both views
        $this->post(route('cart.add', $p->id), ['qty' => 1]);
        $this->post(route('checkout.store'), $extra + [
            'address_id' => 'new', 'shipping_method_id' => $ship->id,
            'receiver_name' => 'علی', 'receiver_mobile' => '09123456789', 'province' => 'تهران', 'city' => 'تهران', 'address' => 'ونک',
        ])->assertRedirectContains('/payment/test/');

        return Order::firstOrFail();
    }

    public function test_checkout_records_device_ip_and_visit_source(): void
    {
        $o = $this->placeOrder(['User-Agent' => self::ANDROID_REDUCED, 'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8'], [
            'client_screen' => '412x915@2.63', 'client_tz' => 'Asia/Tehran', 'client_touch' => '1',
            'ch_platform' => 'Android', 'ch_platform_version' => '14.0.0', 'ch_model' => 'SM-S918B',
        ]);

        $this->assertSame('5.160.10.20', $o->client_ip);
        $ci = $o->client_info;
        $this->assertSame('mobile', $ci['device']);
        $this->assertSame('Android 14', $ci['os'], 'Client Hints give the real Android version');
        $this->assertSame('SM-S918B', $ci['model']);
        $this->assertSame('Chrome 131', $ci['browser']);
        $this->assertSame('fa-IR', $ci['language']);
        $this->assertSame('412x915@2.63', $ci['screen']);
        $this->assertSame('Asia/Tehran', $ci['timezone']);
        $this->assertTrue($ci['touch']);
        $this->assertSame('https://www.google.com/search?q=it2000', $ci['referrer']);
        $this->assertSame('/?utm_source=instagram&utm_campaign=yalda', $ci['landing']);
        $this->assertSame(2, $ci['page_views']);
    }

    public function test_windows_11_is_told_apart_by_client_hints_and_junk_is_dropped(): void
    {
        $o = $this->placeOrder(['User-Agent' => self::WIN_EDGE], [
            'ch_platform' => 'Windows', 'ch_platform_version' => '15.0.0',
            'client_screen' => '<script>alert(1)</script>', 'client_tz' => 'Asia/Tehran"><b>',
        ]);
        $ci = $o->client_info;
        $this->assertSame('Windows 11', $ci['os']);
        $this->assertSame('desktop', $ci['device']);
        $this->assertArrayNotHasKey('screen', $ci);
        $this->assertArrayNotHasKey('timezone', $ci);
    }

    public function test_admin_order_page_shows_the_device_box_and_customer_pages_do_not(): void
    {
        $o = $this->placeOrder(['User-Agent' => self::IPHONE]);

        $this->get(route('account.orders.show', $o->order_number))->assertOk()->assertDontSee('5.160.10.20')->assertDontSee('User-Agent');

        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);
        $this->actingAsStaff($admin)->get(route('admin.orders.show', $o->id))->assertOk()
            ->assertSee('دستگاه مشتری هنگام ثبت سفارش')
            ->assertSee('موبایل')->assertSee('iOS 17.4.1')->assertSee('Safari 17.4')->assertSee('5.160.10.20')
            ->assertSee('https://www.google.com/search?q=it2000');
    }

    public function test_old_orders_without_device_info_still_open(): void
    {
        $o = $this->placeOrder(['User-Agent' => self::IPHONE]);
        $o->update(['client_ip' => null, 'client_info' => null]);

        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);
        $this->actingAsStaff($admin)->get(route('admin.orders.show', $o->id))->assertOk()->assertSee('قبل از فعال شدن ثبت اطلاعات دستگاه');
    }
}
