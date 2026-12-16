<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** On the staging copy the customer login code is shown on the code page (no SMS there); never on the live site. */
class StagingOtpTest extends TestCase
{
    use RefreshDatabase;

    private function requestCode(string $env, string $devMode)
    {
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->app['env'] = $env;
        Setting::put('sms_dev_mode', $devMode, 'sms');
        $this->post(route('login.send'), ['mobile' => '09121234567'])->assertRedirect(route('login.code'));

        return $this->get(route('login.code'))->assertOk();
    }

    public function test_staging_shows_the_code_and_it_logs_in(): void
    {
        $page = $this->requestCode('staging', '1')->assertSee('نسخه آزمایشی: پیامک فرستاده نمی‌شود');
        $this->assertMatchesRegularExpression('/<b class="ltr">(\d{6})<\/b>/', $page->getContent());
        preg_match('/<b class="ltr">(\d{6})<\/b>/', $page->getContent(), $m);

        $this->post(route('login.verify'), ['code' => $m[1]])->assertRedirect(route('account'));
        $this->assertAuthenticated('web');
        $this->assertNull(session('otp_test_code'));
    }

    public function test_code_is_not_shown_when_real_sms_is_on_or_on_the_live_site(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['return' => ['status' => 200]])]);
        Setting::put('sms_enabled', '1', 'sms');
        Setting::put('sms_api_key', 'k', 'sms', true);

        $this->requestCode('staging', '0')->assertDontSee('نسخه آزمایشی: پیامک');
        $this->travel(2)->minutes(); // wait between two codes for the same mobile
        $this->requestCode('production', '1')->assertDontSee('نسخه آزمایشی: پیامک');
        $this->assertNull(session('otp_test_code'));
    }
}
