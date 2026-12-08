<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\StaffUser;
use App\Support\DashboardRange;
use App\Support\UserAgent;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard date filter (Iranian week / Jalali month and year), orders by device and top provinces. */
class DashboardRangeTest extends TestCase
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

    private function tehran(Carbon $c): string
    {
        return $c->copy()->setTimezone('Asia/Tehran')->format('Y-m-d H:i');
    }

    public function test_presets_follow_the_iranian_calendar(): void
    {
        $today = DashboardRange::fromRequest(null, null, null);
        $this->assertSame('today', $today->key);
        $this->assertSame('2026-12-08 00:00', $this->tehran($today->start));
        $this->assertSame('1405/09/17', $today->fromInput);

        // week starts on Saturday
        $week = DashboardRange::fromRequest('week', null, null);
        $this->assertSame('2026-12-05 00:00', $this->tehran($week->start));
        $this->assertSame('1405/09/14', $week->fromInput);

        // 1 Azar 1405
        $month = DashboardRange::fromRequest('month', null, null);
        $this->assertSame('2026-11-22 00:00', $this->tehran($month->start));
        $this->assertSame('1405/09/01', $month->fromInput);

        // 1 Farvardin 1405
        $year = DashboardRange::fromRequest('year', null, null);
        $this->assertSame('2026-03-21 00:00', $this->tehran($year->start));
        $this->assertSame('1405/01/01', $year->fromInput);
        $this->assertSame('1405/09/17', $year->toInput);

        $this->assertSame('today', DashboardRange::fromRequest('nonsense', null, null)->key);
    }

    public function test_custom_range_parsing(): void
    {
        $r = DashboardRange::fromRequest('custom', '۱۴۰۵/۰۸/۰۱', '1405-08-30');
        $this->assertNull($r->error);
        $this->assertSame('2026-10-23 00:00', $this->tehran($r->start));
        $this->assertSame('2026-11-21 23:59', $this->tehran($r->end));
        $this->assertSame(30, $r->days());

        // reversed dates are swapped, an empty "to" means today, a future "to" is cut at today
        $this->assertSame('1405/08/01', DashboardRange::fromRequest('custom', '1405/08/30', '1405/08/01')->fromInput);
        $this->assertSame('1405/09/17', DashboardRange::fromRequest('custom', '1405/09/01', '')->toInput);
        $this->assertSame('1405/09/17', DashboardRange::fromRequest('custom', '1405/09/01', '1406/01/01')->toInput);

        // invalid: 30 Esfand 1404 does not exist (not a leap year), garbage text
        foreach (['1404/12/30', '1405/13/01', 'abc', ''] as $bad) {
            $r = DashboardRange::fromRequest('custom', $bad, '1405/09/10');
            $this->assertSame('today', $r->key, $bad);
            $this->assertNotNull($r->error, $bad);
        }
        $this->assertNotNull(DashboardRange::parseDay('1403/12/30')); // 1403 is a leap year
    }

    public function test_device_buckets(): void
    {
        $this->assertSame('unknown', UserAgent::bucket(null));
        $this->assertSame('unknown', UserAgent::bucket([]));
        $this->assertSame('android', UserAgent::bucket(['device' => 'mobile', 'os' => 'Android 13']));
        $this->assertSame('iphone', UserAgent::bucket(['device' => 'mobile', 'os' => 'iOS 17.4.1']));
        $this->assertSame('desktop', UserAgent::bucket(['device' => 'desktop', 'os' => 'Windows 11']));
        $this->assertSame('desktop', UserAgent::bucket(['device' => 'desktop', 'os' => 'macOS 14.5']));
        $this->assertSame('tablet', UserAgent::bucket(['device' => 'tablet', 'os' => 'iPadOS 16.6']));
        $this->assertSame('tablet', UserAgent::bucket(['device' => 'desktop', 'os' => 'macOS 10.15', 'touch' => true]));
        $this->assertSame('other', UserAgent::bucket(['device' => 'bot']));
    }

    private function order(array $attr): Order
    {
        static $n = 0;
        $n++;
        $customer = Customer::firstOrCreate(['mobile' => '09121111111']);

        return Order::create($attr + [
            'order_number' => 'T-'.$n, 'customer_id' => $customer->id, 'status' => 'paid', 'payment_status' => 'paid',
            'grand_total' => 1_000_000, 'ship_receiver_name' => 'علی', 'ship_receiver_mobile' => '09123456789',
            'ship_province' => 'تهران', 'ship_city' => 'تهران', 'ship_address' => 'ونک', 'paid_at' => now(),
        ]);
    }

    private function admin(): StaffUser
    {
        $this->seed(RolePermissionSeeder::class);

        return StaffUser::create(['name' => 'مدیر', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
    }

    public function test_dashboard_counts_only_paid_orders_in_range(): void
    {
        $android = ['device' => 'mobile', 'os' => 'Android 13'];
        $iphone = ['device' => 'mobile', 'os' => 'iOS 17.4'];
        $pc = ['device' => 'desktop', 'os' => 'Windows 11'];

        // today in Tehran (00:30 Tehran = previous day 21:00 UTC still counts as today)
        $this->order(['client_info' => $android, 'paid_at' => Carbon::parse('2026-12-07 21:00:00', 'UTC'), 'ship_province' => 'اصفهان', 'grand_total' => 5_000_000]);
        $this->order(['client_info' => $android, 'ship_province' => 'اصفهان', 'grand_total' => 3_000_000]);
        $this->order(['client_info' => $iphone]);
        $this->order(['client_info' => $pc, 'ship_province' => 'فارس']);
        $this->order(['client_info' => null, 'ship_province' => 'فارس']); // placed before device info existed
        // not counted: canceled, refunded, unpaid, and yesterday in Tehran
        $this->order(['client_info' => $pc, 'status' => 'canceled', 'ship_province' => 'گیلان']);
        $this->order(['client_info' => $pc, 'status' => 'refunded', 'payment_status' => 'refunded', 'ship_province' => 'گیلان']);
        $this->order(['client_info' => $pc, 'status' => 'pending_payment', 'payment_status' => 'unpaid', 'paid_at' => null, 'ship_province' => 'گیلان']);
        $this->order(['client_info' => $iphone, 'paid_at' => Carbon::parse('2026-12-07 20:00:00', 'UTC'), 'ship_province' => 'قم']);

        $res = $this->actingAsStaff($this->admin())->get(route('staff.dashboard'))->assertOk();
        $data = $res->viewData('devices');
        $this->assertSame(['android' => 2, 'iphone' => 1, 'desktop' => 1, 'tablet' => 0, 'other' => 0, 'unknown' => 1], $data);
        $this->assertSame(5, $res->viewData('orders'));
        $this->assertSame(11_000_000, $res->viewData('sales'));
        $prov = $res->viewData('provinces')->pluck('c', 'p')->map(fn ($c) => (int) $c)->all();
        $this->assertSame(['اصفهان' => 2, 'فارس' => 2, 'تهران' => 1], $prov);
        $this->assertSame('اصفهان', $res->viewData('provinces')->first()->p); // tie broken by sales
        $res->assertSee('فقط سفارش‌های', false)->assertSee('استان‌های پرسفارش')->assertSee('آیفون')->assertSee('نامشخص')
            ->assertDontSee('گیلان');

        // this week includes yesterday's order from Qom
        $week = $this->get(route('staff.dashboard', ['range' => 'week']))->assertOk();
        $this->assertSame(6, $week->viewData('orders'));
        $this->assertSame(2, $week->viewData('devices')['iphone']);
        $week->assertSee('قم');
    }

    public function test_top_provinces_are_limited_to_seven(): void
    {
        foreach (['تهران', 'البرز', 'اصفهان', 'فارس', 'گیلان', 'مازندران', 'قم', 'یزد', 'کرمان'] as $i => $p) {
            for ($k = 0; $k < 10 - $i; $k++) {
                $this->order(['ship_province' => $p]);
            }
        }
        $res = $this->actingAsStaff($this->admin())->get(route('staff.dashboard', ['range' => 'month']))->assertOk();
        $this->assertSame(['تهران', 'البرز', 'اصفهان', 'فارس', 'گیلان', 'مازندران', 'قم'], $res->viewData('provinces')->pluck('p')->all());
        $res->assertDontSee('کرمان');
    }

    public function test_custom_range_and_invalid_input_on_the_page(): void
    {
        $this->order(['paid_at' => Carbon::parse('2026-11-01 10:00:00', 'UTC'), 'ship_province' => 'یزد']); // 10 Aban 1405
        $admin = $this->admin();
        $this->actingAsStaff($admin)->get(route('staff.dashboard', ['range' => 'custom', 'from' => '1405/08/01', 'to' => '1405/08/30']))
            ->assertOk()->assertSee('یزد')->assertSee('۱۴۰۵/۰۸/۰۱ تا ۱۴۰۵/۰۸/۳۰');
        $this->get(route('staff.dashboard', ['range' => 'custom', 'from' => '<script>', 'to' => '']))
            ->assertOk()->assertSee('تاریخ واردشده درست نیست')->assertSee('امروز · ۱۴۰۵/۰۹/۱۷')->assertDontSee('value="<script>"', false);
    }
}
