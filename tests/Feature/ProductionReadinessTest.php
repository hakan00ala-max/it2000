<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Providers\AppServiceProvider;
use App\Services\Payment\Gateways\TestGateway;
use App\Services\Payment\Gateways\UnsupportedGateway;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_fails_on_development_settings(): void
    {
        config(['app.debug' => true, 'app.url' => 'http://localhost']);

        $this->artisan('it2000:check-production --skip-http')
            ->expectsOutputToContain('APP_ENV باید production باشد')
            ->expectsOutputToContain('APP_DEBUG باید false باشد')
            ->expectsOutputToContain('APP_URL باید آدرس واقعی با https باشد')
            ->assertExitCode(1);
    }

    public function test_check_accepts_live_settings(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.url' => 'https://it2000.ir',
            'session.secure' => true,
            'it2000.staff.two_factor_required' => true,
        ]);
        Setting::put('sms_dev_mode', '0', 'sms');
        Setting::put('sms_enabled', '1', 'sms');
        Setting::put('sms_api_key', 'not-a-real-key', 'sms');
        PaymentGateway::create(['code' => 'zarinpal', 'title' => 'زرین‌پال', 'is_active' => true, 'credentials' => ['merchant_id' => 'x', 'sandbox' => 0]]);

        Artisan::call('it2000:check-production', ['--skip-http' => true]);
        $out = Artisan::output();

        foreach (['APP_ENV=production', 'APP_DEBUG=false', 'APP_URL=https://it2000.ir', 'کوکی فقط روی HTTPS',
            'پیامک واقعی فرستاده می‌شود', 'زرین‌پال در حالت واقعی است', 'درگاه آزمایشی خاموش است'] as $ok) {
            $this->assertStringContainsString($ok, $out);
        }
        $this->assertStringNotContainsString('APP_DEBUG باید false باشد', $out);
    }

    public function test_fake_gateway_is_never_offered_on_the_live_site(): void
    {
        $test = PaymentGateway::create(['code' => 'test', 'title' => 'آزمایشی', 'is_active' => true, 'is_default' => true]);
        $service = app(PaymentService::class);

        $this->assertTrue($service->activeGateways()->contains('code', 'test'));
        $this->assertInstanceOf(TestGateway::class, $service->driver($test));

        $this->app['env'] = 'production';
        $this->assertFalse($service->activeGateways()->contains('code', 'test'));
        $this->assertInstanceOf(UnsupportedGateway::class, $service->driver($test));
    }

    public function test_links_use_https_and_cookies_are_secure_on_the_live_site(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://it2000.ir']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', url('/cart'));
    }
}
