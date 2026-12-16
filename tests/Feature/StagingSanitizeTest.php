<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** it2000:staging-sanitize: run on the staging copy right after the live database was imported (scripts/staging-refresh.sh). */
class StagingSanitizeTest extends TestCase
{
    use RefreshDatabase;

    private function liveData(): Customer
    {
        Setting::put('sms_api_key', 'live-key', 'sms', true);
        Setting::put('telegram_bot_token', 'live-token', 'telegram', true);
        Setting::put('telegram_enabled', '1', 'telegram');
        Setting::put('sms_dev_mode', '0', 'sms');
        Setting::put('phone', '02141603');
        PaymentGateway::create(['code' => 'zarinpal', 'title' => 'زرین‌پال', 'is_active' => true, 'is_default' => true, 'credentials' => ['merchant_id' => 'live']]);
        $roleId = DB::table('roles')->insertGetId(['code' => 'admin', 'title' => 'مدیر']);
        DB::table('staff_users')->insert(['name' => 'مدیر', 'mobile' => '09120000000', 'password' => Hash::make('secret-password'), 'role_id' => $roleId, 'status' => 'active',
            'two_factor_secret' => encrypt('ABC'), 'two_factor_confirmed_at' => now(), 'last_login_ip' => '1.2.3.4']);

        $c = Customer::create(['mobile' => '09121234567', 'first_name' => 'علی', 'last_name' => 'رضایی', 'email' => 'ali@example.com']);
        DB::table('addresses')->insert(['customer_id' => $c->id, 'receiver_name' => 'علی', 'receiver_mobile' => '09121234567', 'province' => 'تهران', 'city' => 'تهران', 'address' => 'خیابان واقعی', 'postal_code' => '1234567890', 'lat' => 35.7, 'lng' => 51.4]);
        DB::table('orders')->insert(['order_number' => 'IT-1', 'customer_id' => $c->id, 'status' => 'paid', 'payment_status' => 'paid', 'subtotal' => 100, 'grand_total' => 100,
            'ship_receiver_name' => 'علی', 'ship_receiver_mobile' => '09121234567', 'ship_province' => 'تهران', 'ship_city' => 'تهران', 'ship_address' => 'خیابان واقعی', 'client_ip' => '5.6.7.8']);
        DB::table('contact_messages')->insert(['name' => 'علی', 'mobile' => '09121234567', 'message' => 'سلام', 'created_at' => now()]);
        DB::table('otp_codes')->insert(['mobile' => '09121234567', 'code_hash' => 'x', 'purpose' => 'login', 'expires_at' => now(), 'created_at' => now()]);

        return $c;
    }

    public function test_refuses_outside_staging(): void
    {
        $this->liveData();
        foreach (['production', 'local', 'testing'] as $env) {
            $this->app['env'] = $env;
            $this->artisan('it2000:staging-sanitize --force')->assertExitCode(1);
        }
        $this->app['env'] = 'staging';
        config(['app.url' => 'https://it2000.ir']);
        $this->artisan('it2000:staging-sanitize --force')->assertExitCode(1);

        $this->assertSame('09121234567', Customer::first()->mobile, 'nothing changed');
    }

    public function test_makes_the_copy_safe_to_test_on(): void
    {
        $c = $this->liveData();
        $this->app['env'] = 'staging';
        config(['app.url' => 'https://new.it2000.ir', 'it2000.payment.test_gateway' => true]);

        $this->artisan('it2000:staging-sanitize --force')->assertExitCode(0);

        // secrets gone, services off, fake bank on
        $this->assertNull(Setting::get('sms_api_key'));
        $this->assertNull(Setting::get('telegram_bot_token'));
        $this->assertSame('0', Setting::get('telegram_enabled'));
        $this->assertSame('1', Setting::get('sms_dev_mode'));
        $this->assertSame('02141603', Setting::get('phone'), 'shop content stays');
        $zp = DB::table('payment_gateways')->where('code', 'zarinpal')->first();
        $this->assertNull($zp->credentials);
        $this->assertSame(0, (int) $zp->is_active);
        $this->assertSame(['test'], app(PaymentService::class)->activeGateways()->pluck('code')->all());

        // staff keep the password, set up two-step login again
        $staff = DB::table('staff_users')->first();
        $this->assertTrue(Hash::check('secret-password', $staff->password));
        $this->assertNull($staff->two_factor_secret);
        $this->assertNull($staff->two_factor_confirmed_at);

        // no real customer data
        $c->refresh();
        $this->assertSame('0999'.str_pad((string) $c->id, 7, '0', STR_PAD_LEFT), $c->mobile);
        $this->assertNull($c->email);
        $this->assertSame('آدرس آزمایشی', DB::table('addresses')->value('address'));
        $order = DB::table('orders')->first();
        $this->assertSame('09990000000', $order->ship_receiver_mobile);
        $this->assertNull($order->client_ip);
        $this->assertSame('paid', $order->status, 'orders stay for reports');
        $this->assertSame(0, DB::table('contact_messages')->count());
        $this->assertSame(0, DB::table('otp_codes')->count());

        // the copy still works as a shop
        $this->get('/')->assertOk()->assertSee('نسخه آزمایشی سایت');
    }
}
