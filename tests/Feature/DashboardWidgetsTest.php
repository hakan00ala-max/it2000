<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\PageView;
use App\Models\Product;
use App\Models\Role;
use App\Models\StaffUser;
use App\Support\DashboardRange;
use App\Support\Jalali;
use App\Support\TrafficSource;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Extra dashboard widgets (comparison, products, customers, sources, funnel, coupons, heatmap) and Tehran time display. */
class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Tuesday 17 Azar 1405, 12:00 in Tehran (08:30 UTC)
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:30:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function local(Carbon $c): string
    {
        return $c->copy()->setTimezone('Asia/Tehran')->format('Y-m-d H:i');
    }

    public function test_previous_period_matches_the_elapsed_time(): void
    {
        $p = DashboardRange::fromRequest('today', null, null)->previous();
        $this->assertSame(['2026-12-07 00:00', '2026-12-07 12:00'], [$this->local($p->start), $this->local($p->end)]);

        $p = DashboardRange::fromRequest('week', null, null)->previous();
        $this->assertSame(['2026-11-28 00:00', '2026-12-01 12:00'], [$this->local($p->start), $this->local($p->end)]);

        // Azar 1-17 -> Aban 1-17 (1 Aban 1405 = 23 Oct 2026)
        $p = DashboardRange::fromRequest('month', null, null)->previous();
        $this->assertSame('2026-10-23 00:00', $this->local($p->start));
        $this->assertSame('1405/08/17', $p->toInput);

        // 1 Farvardin 1404 = 21 Mar 2025
        $p = DashboardRange::fromRequest('year', null, null)->previous();
        $this->assertSame('2025-03-21 00:00', $this->local($p->start));

        // 10 days -> the 10 days before
        $p = DashboardRange::fromRequest('custom', '1405/09/01', '1405/09/10')->previous();
        $this->assertSame(['1405/08/21', '1405/08/30'], [$p->fromInput, $p->toInput]);
    }

    public function test_traffic_sources(): void
    {
        $this->assertSame('unknown', TrafficSource::classify(null));
        $this->assertSame('direct', TrafficSource::classify(['device' => 'mobile']));
        $this->assertSame('google', TrafficSource::classify(['referrer' => 'https://www.google.com/search?q=x']));
        $this->assertSame('google', TrafficSource::classify(['referrer' => 'https://www.google.co.ir/']));
        $this->assertSame('instagram', TrafficSource::classify(['referrer' => 'https://l.instagram.com/?u=x']));
        $this->assertSame('telegram', TrafficSource::classify(['referrer' => 'https://t.me/it2000']));
        $this->assertSame('torob', TrafficSource::classify(['referrer' => 'https://torob.com/p/123']));
        $this->assertSame('search', TrafficSource::classify(['referrer' => 'https://www.bing.com/']));
        $this->assertSame('referral', TrafficSource::classify(['referrer' => 'https://blog.example.ir/post']));
        // a utm tag on the landing page wins over the referrer
        $this->assertSame('instagram', TrafficSource::classify(['referrer' => 'https://www.google.com/', 'landing' => '/?utm_source=instagram&utm_campaign=yalda']));
    }

    public function test_times_are_shown_and_read_in_tehran_time(): void
    {
        // stored UTC 20:45 on 7 Dec = 00:15 on 8 Dec in Tehran
        $this->assertSame('1405/09/17 00:15', Jalali::format(Carbon::parse('2026-12-07 20:45:00', 'UTC'), 'Y/m/d H:i', false));
        $this->assertSame('1405/09/17 00:15', jinput(Carbon::parse('2026-12-07 20:45:00', 'UTC')));
        // a time typed in the admin is Tehran time and is stored as UTC
        $this->assertSame('2026-12-07 20:45:00', Jalali::parse('1405/09/17 00:15')->setTimezone('UTC')->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', Jalali::parse('1405/09/17 00:15')->getTimezone()->getName());
    }

    private function order(array $attr): Order
    {
        static $n = 0;
        $n++;

        return Order::create($attr + [
            'order_number' => 'W-'.$n, 'status' => 'paid', 'payment_status' => 'paid', 'grand_total' => 1_000_000,
            'ship_receiver_name' => 'علی', 'ship_receiver_mobile' => '09123456789', 'ship_province' => 'تهران', 'ship_city' => 'تهران',
            'ship_address' => 'ونک', 'paid_at' => now(),
        ]);
    }

    public function test_widgets_on_the_page(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'مدیر', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $old = Customer::create(['mobile' => '09121111111']);
        $new = Customer::create(['mobile' => '09122222222']);
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $mon = Product::create(['name' => 'مانیتور ۲۴', 'slug' => 'm24', 'category_id' => $cat->id, 'price' => 1_000_000, 'stock_quantity' => 5, 'status' => 'active']);
        $code = Discount::create(['code' => 'YALDA', 'title' => 'یلدا', 'type' => 'percent', 'value' => 10, 'is_active' => true]);

        // a purchase last month makes $old a returning customer; yesterday's sale is the "previous period" for today
        $this->order(['customer_id' => $old->id, 'paid_at' => now()->subMonth()]);
        $this->order(['customer_id' => $old->id, 'paid_at' => now()->subDay(), 'grand_total' => 2_000_000]);
        // today, Tuesday ~11:30 Tehran
        $a = $this->order(['customer_id' => $old->id, 'paid_at' => now()->subHour(), 'grand_total' => 3_000_000,
            'client_info' => ['device' => 'mobile', 'os' => 'Android 14', 'referrer' => 'https://www.google.com/']]);
        $b = $this->order(['customer_id' => $new->id, 'paid_at' => now()->subHour(), 'grand_total' => 900_000, 'discount_id' => $code->id, 'coupon_amount' => 100_000,
            'client_info' => ['device' => 'mobile', 'os' => 'iOS 17', 'landing' => '/?utm_source=instagram']]);
        DB::table('order_items')->insert([
            ['order_id' => $a->id, 'product_id' => $mon->id, 'product_name' => 'مانیتور ۲۴', 'unit_price' => 1_500_000, 'quantity' => 2, 'line_total' => 3_000_000],
            ['order_id' => $b->id, 'product_id' => $mon->id, 'product_name' => 'مانیتور ۲۴', 'unit_price' => 1_000_000, 'quantity' => 1, 'line_total' => 1_000_000],
        ]);
        foreach (['v1', 'v2', 'v3', 'v4', 'v1'] as $v) {
            PageView::create(['confirmed' => true, 'path' => '/', 'visitor_token' => $v, 'created_at' => now()->subMinutes(30)]);
        }
        $cart = Cart::create(['session_token' => 's1', 'customer_id' => $new->id, 'status' => 'active', 'last_activity_at' => now()->subHours(2)]);
        DB::table('cart_items')->insert(['cart_id' => $cart->id, 'product_id' => $mon->id, 'quantity' => 2]);

        $res = $this->actingAsStaff($admin)->get(route('staff.dashboard'))->assertOk();
        $this->assertSame(2, $res->viewData('orders'));
        $this->assertSame(['orders' => 1, 'sales' => 2_000_000, 'avg' => 2_000_000, 'conversion' => null], $res->viewData('kpiPrev'));
        $this->assertEqualsWithDelta(50.0, $res->viewData('conversion'), 0.01); // 2 orders / 4 visitors
        $this->assertSame(3, (int) $res->viewData('products')->first()->q);
        $this->assertSame('مانیتور', $res->viewData('categories')['rows']->first()->n);
        $this->assertSame(['new' => 1, 'returning' => 1, 'newOrders' => 1, 'retOrders' => 1, 'newSales' => 900_000, 'retSales' => 3_000_000], $res->viewData('customers'));
        $this->assertSame(['google', 'instagram'], array_keys($res->viewData('sources')));
        $funnel = $res->viewData('funnel');
        $this->assertSame([4, 1, 4, 2], array_column($funnel['steps'], 'n'));
        $this->assertSame(1, $funnel['abandoned']);
        $this->assertSame(2_000_000, $funnel['abandonedValue']);
        $coupons = $res->viewData('coupons');
        $this->assertSame(1, $coupons['orders']);
        $this->assertSame(100_000, $coupons['discount']);
        // Tuesday (index 3 from Saturday), 09:00-12:00 block
        $this->assertSame(2, $res->viewData('heat')[3][3]);
        $this->assertSame(2, array_sum(array_column($res->viewData('trend'), 'c')));
        $res->assertSee('روند فروش')->assertSee('محصولات پرفروش')->assertSee('مشتری برگشتی')->assertSee('گوگل')
            ->assertSee('قیف فروش')->assertSee('YALDA')->assertSee('سه‌شنبه ساعت ۹ تا ۱۲');

        // year view groups the trend by Jalali month (Farvardin..Azar = 9 months)
        $this->assertCount(9, $this->get(route('staff.dashboard', ['range' => 'year']))->assertOk()->viewData('trend'));
    }
}
