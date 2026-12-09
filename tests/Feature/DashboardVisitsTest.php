<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackPageView;
use App\Models\PageView;
use App\Models\Product;
use App\Models\Role;
use App\Models\StaffUser;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Site visits on the dashboard and what the tracker counts. */
class DashboardVisitsTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tracker_counts_people_not_bots_or_staff(): void
    {
        $this->withHeaders(['User-Agent' => self::UA])->withServerVariables(['REMOTE_ADDR' => '5.120.33.77'])->get('/')->assertOk();
        $this->assertSame(1, PageView::count());
        $this->assertSame('5.120.33.0', PageView::first()->ip); // last block dropped for privacy
        $this->assertSame('mobile', PageView::first()->device_type);

        foreach (['Mozilla/5.0 (compatible; Googlebot/2.1)', 'TelegramBot (like TwitterBot)', 'WhatsApp/2.23', 'Mozilla/5.0 HeadlessChrome/120', ''] as $ua) {
            $this->withHeaders(['User-Agent' => $ua])->get('/')->assertOk();
        }
        $this->withHeaders(['User-Agent' => self::UA, 'Sec-Purpose' => 'prefetch'])->get('/')->assertOk();
        $this->assertSame(1, PageView::count());

        $this->seed(RolePermissionSeeder::class);
        $staff = StaffUser::create(['name' => 'x', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x', 'role_id' => Role::where('code', 'operator')->value('id'), 'status' => 'active']);
        $this->actingAs($staff, 'staff')->withHeaders(['User-Agent' => self::UA])->get('/')->assertOk();
        $this->assertSame(1, PageView::count());
    }

    public function test_a_view_counts_only_after_the_browser_confirms_it(): void
    {
        $page = $this->withHeaders(['User-Agent' => self::UA])->get('/')->assertOk();
        preg_match('/<meta name="pv" content="([A-Za-z0-9]{20})">/', $page->getContent(), $m);
        $this->assertNotEmpty($m, 'the page carries its one-time code');
        $pv = PageView::firstOrFail();
        $this->assertFalse($pv->confirmed);
        $this->assertSame(0, PageView::human()->count());

        // a request without the visitor cookie (a script replaying the code) does nothing
        $this->post(route('track.view'), ['t' => $m[1]])->assertNoContent();
        $this->assertFalse($pv->fresh()->confirmed);

        $this->withCookie('vt', $pv->visitor_token)->post(route('track.view'), ['t' => $m[1]])->assertNoContent();
        $this->assertTrue($pv->fresh()->confirmed);
        $this->assertSame(1, PageView::human()->count());
    }

    public function test_unconfirmed_views_are_not_in_the_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'مدیر', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        PageView::create(['path' => '/search', 'visitor_token' => 'bot1', 'created_at' => now()->subHour()]);
        PageView::create(['path' => '/search', 'visitor_token' => 'bot2', 'created_at' => now()->subHour()]);
        PageView::create(['confirmed' => true, 'path' => '/', 'visitor_token' => 'p1', 'created_at' => now()->subHour()]);
        $v = $this->actingAsStaff($admin)->get(route('staff.dashboard'))->assertOk()->viewData('visits');
        $this->assertSame(1, $v['views']);
        $this->assertSame(1, $v['visitors']);
    }

    public function test_ipv6_is_masked(): void
    {
        $this->assertSame('2a01:5ec0:1234::', TrackPageView::maskIp('2a01:5ec0:1234:5678:9abc:def0:1:2'));
        $this->assertNull(TrackPageView::maskIp(null));
    }

    public function test_visits_widget(): void
    {
        // Tuesday 17 Azar 1405, 12:00 Tehran
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:30:00', 'UTC'));
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'مدیر', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cat = \App\Models\Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        Product::create(['name' => 'مانیتور ۲۴ اینچ', 'slug' => 'm24', 'category_id' => $cat->id, 'price' => 1, 'stock_quantity' => 1, 'status' => 'active']);
        $views = [['v1', '/', 120], ['v1', '/product/m24', 118], ['v2', '/product/m24', 60], ['v3', '/', 3], ['v1', '/', 2]];
        foreach ($views as [$t, $path, $min]) {
            PageView::create(['confirmed' => true, 'path' => $path, 'visitor_token' => $t, 'device_type' => $t === 'v3' ? 'desktop' : 'mobile', 'created_at' => now()->subMinutes($min)]);
        }
        // yesterday, for the comparison
        PageView::create(['confirmed' => true, 'path' => '/', 'visitor_token' => 'old', 'created_at' => now()->subDay()]);

        $res = $this->actingAsStaff($admin)->get(route('staff.dashboard'))->assertOk();
        $v = $res->viewData('visits');
        $this->assertSame(5, $v['views']);
        $this->assertSame(3, $v['visitors']);
        $this->assertSame(1, $v['prevViews']);
        $this->assertSame(2, $v['online']); // v1 and v3 in the last 5 minutes
        $this->assertSame(2, $v['mobile']);
        $this->assertSame(1, $v['desktop']);
        $this->assertSame('صفحه اصلی', $v['pages'][0]['label']);
        $this->assertSame('محصول: مانیتور ۲۴ اینچ', $v['pages'][1]['label']);
        // 10:00 Tehran bucket: v1 twice -> 2 views, 1 visitor
        $this->assertSame(['v' => 2, 'u' => 1], array_intersect_key($v['trend'][10], ['v' => 1, 'u' => 1]));
        $res->assertSee('بازدید سایت')->assertSee('بازدیدکننده یکتا')->assertSee('نفر آنلاین');
    }
}
