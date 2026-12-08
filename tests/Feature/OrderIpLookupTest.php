<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\StaffUser;
use App\Support\IpLookup;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The admin order page shows where the customer's IP is (country/province/city) and its ISP, looked up once and kept on the order. */
class OrderIpLookupTest extends TestCase
{
    use RefreshDatabase;

    private const IPWHOIS_IRANCELL = [
        'ip' => '5.160.10.20', 'success' => true, 'type' => 'IPv4', 'country' => 'Iran', 'country_code' => 'IR',
        'region' => 'Tehran', 'city' => 'Tehran',
        'connection' => ['asn' => 44244, 'org' => 'Iran Cell Service and Communication Company', 'isp' => 'MTN Irancell', 'domain' => 'irancell.ir'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['it2000.ip_lookup.enabled' => true, 'it2000.ip_lookup.providers' => ['ipwhois', 'ipapi']]);
        Http::preventStrayRequests();
    }

    private function order(?string $ip, array $ci = ['device' => 'mobile']): Order
    {
        return Order::forceCreate([
            'order_number' => 'IT-'.random_int(10000, 99999), 'customer_id' => Customer::firstOrCreate(['mobile' => '09121111111'])->id,
            'status' => 'paid', 'payment_status' => 'paid', 'subtotal' => 1000, 'grand_total' => 1000,
            'ship_receiver_name' => 'علی', 'ship_receiver_mobile' => '09123456789', 'ship_province' => 'تهران', 'ship_city' => 'تهران', 'ship_address' => 'ونک',
            'client_ip' => $ip, 'client_info' => $ci,
        ]);
    }

    private function admin(): static
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);

        return $this->actingAsStaff(StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]));
    }

    public function test_iranian_ip_is_shown_in_persian_and_saved_on_the_order(): void
    {
        Http::fake(['ipwho.is/*' => Http::response(self::IPWHOIS_IRANCELL)]);
        $o = $this->order('5.160.10.20');

        $this->admin()->get(route('admin.orders.show', $o->id))->assertOk()
            ->assertSee('موقعیت تقریبی آی‌پی')->assertSee('ایران، تهران')
            ->assertSee('ایرانسل')->assertSee('MTN Irancell')->assertSee('AS44244')
            ->assertDontSee('فیلترشکن');

        $geo = $o->fresh()->client_info['ip_geo'];
        $this->assertSame(['IR', 'تهران', 'ایرانسل', 'ipwhois'], [$geo['country_code'], $geo['region_fa'], $geo['isp_fa'], $geo['source']]);
        $this->assertSame('mobile', $o->fresh()->client_info['device'], 'the rest of the device info is kept');

        // second visit uses the saved answer, no new request
        $this->get(route('admin.orders.show', $o->id))->assertOk()->assertSee('ایرانسل');
        Http::assertSentCount(1);
    }

    public function test_falls_back_to_second_provider_and_flags_foreign_ip(): void
    {
        Http::fake([
            'ipwho.is/*' => Http::response('rate limited', 429),
            'ip-api.com/*' => Http::response(['status' => 'success', 'country' => 'Germany', 'countryCode' => 'DE', 'regionName' => 'Hesse',
                'city' => 'Frankfurt am Main', 'isp' => 'Hetzner Online GmbH', 'org' => '<b>Hetzner</b>', 'as' => 'AS24940 Hetzner Online GmbH']),
        ]);
        $o = $this->order('88.99.1.2');

        $this->admin()->get(route('admin.orders.show', $o->id))->assertOk()
            ->assertSee('Germany، Hesse، Frankfurt am Main')->assertSee('Hetzner Online GmbH')->assertSee('AS24940')
            ->assertSee('فیلترشکن')->assertDontSee('<b>Hetzner</b>', false);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://ip-api.com/json/88.99.1.2'));
        $this->assertSame('ipapi', $o->fresh()->client_info['ip_geo']['source']);
    }

    public function test_private_ip_is_never_sent_and_failed_lookup_does_not_break_the_page(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $local = $this->order('192.168.1.10');
        $this->admin()->get(route('admin.orders.show', $local->id))->assertOk()->assertSee('آی‌پی داخلی یا خصوصی است');
        Http::assertNothingSent();

        $o = $this->order('2.176.10.10');
        $this->get(route('admin.orders.show', $o->id))->assertOk()->assertSee('سرویس استعلام آی‌پی در دسترس نبود');
        $this->assertArrayNotHasKey('ip_geo', $o->fresh()->client_info);
        Http::assertSentCount(2); // both providers tried once

        // the failure is remembered, so opening the page again does not wait for the services again
        $this->get(route('admin.orders.show', $o->id))->assertOk();
        Http::assertSentCount(2);
    }

    public function test_lookup_can_be_turned_off(): void
    {
        config(['it2000.ip_lookup.enabled' => false]);
        Http::fake();
        $o = $this->order('5.160.10.20');
        $this->admin()->get(route('admin.orders.show', $o->id))->assertOk()->assertSee('5.160.10.20');
        Http::assertNothingSent();
    }

    public function test_localize_province_city_and_isp_spellings(): void
    {
        $g = IpLookup::localize(['country_code' => 'IR', 'region' => 'Khorasan-e Razavi', 'city' => 'Mashhad', 'isp' => 'Mobile Communication Company of Iran PLC']);
        $this->assertSame(['خراسان رضوی', 'مشهد', 'همراه اول'], [$g['region_fa'], $g['city_fa'], $g['isp_fa']]);

        $g = IpLookup::localize(['country_code' => 'IR', 'region' => 'Kermanshah Province', 'city' => 'Eslamabad-e Gharb', 'isp' => 'Iran Telecommunication Company PJS']);
        $this->assertSame(['کرمانشاه', 'مخابرات ایران'], [$g['region_fa'], $g['isp_fa']]);
        $this->assertArrayNotHasKey('city_fa', $g, 'unknown small towns stay in English');

        $g = IpLookup::localize(['country_code' => 'IR', 'region' => 'Esfahan', 'isp' => 'Aria Shatel Company Ltd']);
        $this->assertSame(['اصفهان', 'شاتل'], [$g['region_fa'], $g['isp_fa']]);

        $this->assertFalse(IpLookup::isPublic('10.0.0.5'));
        $this->assertFalse(IpLookup::isPublic('127.0.0.1'));
        $this->assertFalse(IpLookup::isPublic('::1'));
        $this->assertFalse(IpLookup::isPublic(null));
        $this->assertTrue(IpLookup::isPublic('2a01:5ec0::1'));
    }

    public function test_artisan_check_command(): void
    {
        Http::fake(['ipwho.is/*' => Http::response(self::IPWHOIS_IRANCELL)]);
        $this->artisan('it2000:ip-lookup', ['ip' => '5.160.10.20'])->expectsOutputToContain('MTN Irancell')->assertSuccessful();
        $this->artisan('it2000:ip-lookup', ['ip' => '192.168.0.1'])->assertFailed();
    }
}
