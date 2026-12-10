<?php

namespace Tests\Feature;

use App\Exceptions\OtpException;
use App\Models\Role;
use App\Models\StaffUser;
use App\Services\OtpService;
use App\Support\QrSvg;
use App\Support\Totp;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_login_creates_customer(): void
    {
        $svc = app(OtpService::class);
        $code = $svc->issue('09121234567', '127.0.0.1');
        $customer = $svc->verify('۰۹۱۲۱۲۳۴۵۶۷', $code);

        $this->assertSame('09121234567', $customer->mobile);
        $this->assertNotNull($customer->mobile_verified_at);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_code_cannot_be_reused(): void
    {
        $svc = app(OtpService::class);
        $code = $svc->issue('09121234567');
        $svc->verify('09121234567', $code);
        $this->expectException(OtpException::class);
        $svc->verify('09121234567', $code);
    }

    public function test_wrong_codes_lock_the_code(): void
    {
        $svc = app(OtpService::class);
        $code = $svc->issue('09121234567');
        for ($i = 0; $i < 5; $i++) {
            try {
                $svc->verify('09121234567', $code === '000000' ? '111111' : '000000');
            } catch (OtpException) {
            }
        }
        $this->expectException(OtpException::class);
        $svc->verify('09121234567', $code); // even the right code is refused after 5 failures
    }

    public function test_resend_cooldown(): void
    {
        $svc = app(OtpService::class);
        $svc->issue('09121234567');
        $this->expectException(OtpException::class);
        $svc->issue('09121234567');
    }

    public function test_http_customer_flow(): void
    {
        $code = app(OtpService::class)->issue('09121234567');
        $this->post('/login', ['mobile' => '09129999999'])->assertRedirect('/login/code'); // another number, new code
        $this->withSession(['otp_mobile' => '09121234567'])->post('/login/code', ['code' => $code])->assertRedirect('/account');
        $this->assertAuthenticated('web');
    }

    public function test_account_requires_login(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    private function makeStaff(array $over = []): StaffUser
    {
        // real roles + permissions, so the admin can open the dashboard like on the live site
        $this->seed(RolePermissionSeeder::class);
        $role = Role::where('code', 'admin')->firstOrFail();

        return StaffUser::create(array_merge([
            'name' => 'تست', 'mobile' => '09120000000', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => $role->id, 'status' => 'active', 'must_change_password' => false,
        ], $over));
    }

    public function test_staff_login_wrong_password(): void
    {
        $this->makeStaff();
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'nope'])->assertSessionHasErrors('identifier');
        $this->assertGuest('staff');
    }

    public function test_staff_login_locks_after_five_failures(): void
    {
        $this->makeStaff();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'bad']);
        }
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x'])->assertSessionHasErrors('identifier');
        $this->assertGuest('staff');
    }

    public function test_staff_login_without_2fa_when_not_required(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->makeStaff();
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x'])->assertRedirect('/admin');
        $this->assertAuthenticated('staff');
        $this->get('/admin')->assertOk();
    }

    public function test_forced_password_change(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->makeStaff(['must_change_password' => true]);
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x']);
        $this->get('/admin')->assertRedirect('/admin/password');
    }

    public function test_2fa_flow(): void
    {
        $secret = Totp::generateSecret();
        $this->makeStaff(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x'])->assertRedirect('/admin/two-factor');
        $this->assertGuest('staff');
        $this->post('/admin/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/admin/two-factor', ['code' => Totp::code($secret)])->assertRedirect('/admin');
        $this->assertAuthenticated('staff');
    }

    public function test_2fa_setup_required(): void
    {
        $this->makeStaff();
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x']);
        $this->get('/admin')->assertRedirect('/admin/two-factor/setup');
    }

    public function test_2fa_setup_shows_local_qr_and_manual_key(): void
    {
        $this->makeStaff();
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x']);
        $html = $this->get('/admin/two-factor/setup')->assertOk()->getContent();

        $secret = session('staff_2fa_new');
        $this->assertNotEmpty($secret);
        $this->assertStringContainsString('class="qr-box"', $html);
        $this->assertMatchesRegularExpression('/<svg[^>]*>.*<path/s', $html);
        $this->assertStringContainsString($secret, $html); // manual fallback stays
        $this->assertStringNotContainsString('<?xml', $html);
        // the secret must never be sent to a third-party QR service
        $ownHost = preg_quote(parse_url(url('/'), PHP_URL_HOST), '/'); // the site's own logo image is fine
        $this->assertDoesNotMatchRegularExpression('/<img[^>]+src="https?:\/\/(?!'.$ownHost.'[:\/])/i', $html);
        $this->assertStringNotContainsString('otpauth', $html);
    }

    public function test_qr_svg_helper_renders_inline_svg(): void
    {
        $svg = QrSvg::make(Totp::uri('JBSWY3DPEHPK3PXP', '09120000000'));
        $this->assertNotNull($svg);
        $this->assertStringStartsWith('<svg', $svg);
    }

    public function test_disabled_staff_cannot_login(): void
    {
        $this->makeStaff(['status' => 'disabled']);
        $this->post('/admin/login', ['identifier' => '09120000000', 'password' => 'Str0ng-Passw0rd-x'])->assertSessionHasErrors('identifier');
        $this->assertGuest('staff');
    }
}
