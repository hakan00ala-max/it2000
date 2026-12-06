<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\OtpCode;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\StaffUser;
use App\Services\OtpService;
use App\Services\Sms\SmsSender;
use App\Support\SafeUrl;
use App\Support\Totp;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression tests for the findings of docs/security-audit.md.
 * Each test reproduces the attack that worked before the fix.
 */
class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    private function staff(string $role, array $over = []): StaffUser
    {
        $this->seed(RolePermissionSeeder::class);

        return StaffUser::create($over + ['name' => $role, 'mobile' => '091200000'.str_pad((string) (StaffUser::count() + 1), 2, '0', STR_PAD_LEFT),
            'password' => self::PW, 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active', 'must_change_password' => false]);
    }

    private function product(array $over = []): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'c'], ['name' => 'c']);

        return Product::create($over + ['name' => 'P', 'slug' => 'p-'.uniqid(), 'category_id' => $cat->id, 'price' => 1_000_000, 'stock_quantity' => 5, 'status' => 'active']);
    }

    // ---- SEC-01: SVG (JavaScript) upload into the product gallery ----

    public function test_product_gallery_rejects_svg_and_html_uploads(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        Storage::fake('public');
        $p = $this->product();
        $this->actingAsStaff($this->staff('manager'));
        $form = ['name' => $p->name, 'category_id' => $p->category_id, 'status' => 'active', 'price' => $p->price, 'stock_quantity' => 5];

        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post("/admin/products/{$p->id}", $form + ['images' => [$svg]])->assertSessionHasErrors('images.0');
        // HTML renamed to .png: the real content type (finfo) is checked, not the name
        $tmp = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($tmp, '<html><body><script>alert(1)</script></body></html>');
        $html = new UploadedFile($tmp, 'x.png', null, null, true);
        $this->post("/admin/products/{$p->id}", $form + ['images' => [$html]])->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('product_images', 0);

        $this->post("/admin/products/{$p->id}", $form + ['images' => [UploadedFile::fake()->image('ok.png')]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_images', 1);
    }

    public function test_used_item_gallery_rejects_svg(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        Storage::fake('public');
        $this->actingAsStaff($this->staff('manager'));
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');
        $this->post('/admin/used', ['title' => 'Laptop', 'price' => 1000, 'status' => 'active', 'images' => [$svg]])->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('used_item_images', 0);
    }

    // ---- SEC-02: javascript: links in menus / banners / maps ----

    public function test_safe_url_rules(): void
    {
        foreach (['/discounts', 'discounts', 'https://it2000.ir/a', 'http://x.ir', 'tel:02112345678', 'mailto:a@b.ir', '#top'] as $ok) {
            $this->assertTrue(SafeUrl::isSafe($ok), $ok);
        }
        foreach (['javascript:alert(1)', 'javascript://x/%0aalert(1)', 'JaVaScRiPt:alert(1)', " javascript:alert(1)", "java\tscript:alert(1)",
            'data:text/html,<script>alert(1)</script>', 'vbscript:x', '//evil.com', '/\\evil.com', 'https:evil', ''] as $bad) {
            $this->assertFalse(SafeUrl::isSafe($bad), $bad);
        }
    }

    public function test_menu_and_banner_links_reject_javascript(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->actingAsStaff($this->staff('admin'));
        $this->post('/admin/menu', ['title' => 'x', 'url' => 'javascript://x/%0aalert(1)', 'location' => 'header', 'is_visible' => 1])->assertSessionHasErrors('url');
        $this->post('/admin/banners', ['type' => 'promo', 'color_theme' => 'dark', 'button_text' => 'x', 'button_url' => 'javascript://x/%0aalert(1)', 'is_active' => 1])
            ->assertSessionHasErrors('button_url');
        $this->post('/admin/settings/general', ['map_google' => 'javascript://x/%0aalert(1)'])->assertSessionHasErrors('map_google');

        $this->post('/admin/menu', ['title' => 'ok', 'url' => '/discounts', 'location' => 'header', 'is_visible' => 1])->assertSessionHasNoErrors();
    }

    public function test_bad_links_already_in_the_database_are_not_rendered(): void
    {
        MenuItem::create(['title' => 'old', 'url' => 'javascript://x/%0aalert(1)', 'location' => 'header', 'is_visible' => true]);
        Banner::create(['type' => 'promo', 'text' => 'promo', 'button_text' => 'go', 'button_url' => 'javascript://x/%0aalert(2)', 'is_active' => true]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('javascript:', $html);
    }

    // ---- SEC-03: suspended customers kept their session ----

    public function test_suspended_customer_is_signed_out(): void
    {
        $c = Customer::create(['mobile' => '09121111111']);
        $this->actingAs($c, 'web')->get('/account')->assertOk();

        $c->update(['status' => 'suspended']);
        $this->get('/account')->assertRedirect('/login');
        $this->assertGuest('web');
    }

    // ---- SEC-04: staff sessions survive a password / 2FA reset ----

    public function test_staff_session_ends_when_password_is_reset_by_admin(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $u = $this->staff('manager');
        $this->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();

        $u->forceFill(['password' => 'An0ther-Passw0rd-x'])->save(); // admin resets it (e.g. after a leak)
        $this->app['auth']->forgetGuards(); // next request loads the staff row again, as a real request would
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest('staff');
    }

    public function test_own_password_change_keeps_the_current_session(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $u = $this->staff('manager');
        $this->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW]);
        $this->post('/admin/password', ['current_password' => self::PW, 'password' => 'New-Passw0rd-123', 'password_confirmation' => 'New-Passw0rd-123'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    // ---- SEC-05: 2FA code replay and per-IP 2FA limit ----

    public function test_totp_code_cannot_be_used_twice(): void
    {
        $secret = Totp::generateSecret();
        $u = $this->staff('manager', ['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $code = Totp::code($secret);

        $this->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW]);
        $this->post('/admin/two-factor', ['code' => $code])->assertRedirect('/admin');

        $this->post('/admin/logout');
        $this->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW]);
        $this->post('/admin/two-factor', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('staff');
    }

    public function test_2fa_guess_limit_is_per_account_not_per_ip(): void
    {
        $secret = Totp::generateSecret();
        $u = $this->staff('manager', ['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $wrong = Totp::code($secret) === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $ip = "10.0.0.$i"; // attacker switches IP for every guess
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW]);
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/admin/two-factor', ['code' => $wrong]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])->post('/admin/two-factor', ['code' => Totp::code($secret)])->assertSessionHasErrors('code');
        $this->assertGuest('staff');
    }

    public function test_password_guessing_from_many_ips_is_limited_per_account(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $u = $this->staff('admin');
        for ($i = 0; $i < 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.1.0.$i"])->post('/admin/login', ['identifier' => $u->mobile, 'password' => 'wrong-'.$i]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.1.1'])->post('/admin/login', ['identifier' => $u->mobile, 'password' => self::PW])->assertSessionHasErrors('identifier');
        $this->assertGuest('staff');
    }

    // ---- SEC-06: OTP guess counter must hold under parallel requests ----

    public function test_otp_guess_counter_is_enforced_by_the_database(): void
    {
        $svc = app(OtpService::class);
        $code = $svc->issue('09121234567');
        // simulate parallel requests that all passed an old "attempts < 5" check: the row is already at the limit
        OtpCode::query()->update(['attempts' => config('it2000.otp.max_attempts')]);
        $this->expectException(\App\Exceptions\OtpException::class);
        $svc->verify('09121234567', $code);
    }

    // ---- SEC-07: paying an old unpaid order after the price went up ----

    public function test_old_unpaid_order_cannot_be_paid_after_price_change(): void
    {
        DB::table('payment_gateways')->insert(['code' => 'test', 'title' => 'test', 'is_active' => true, 'is_default' => true]);
        $p = $this->product(['price' => 10_000_000]);
        $c = Customer::create(['mobile' => '09121111111']);
        $ship = ShippingMethod::create(['code' => 'post', 'title' => 'پست', 'is_active' => true]);
        $this->actingAs($c, 'web')->post('/cart/add/'.$p->id, ['qty' => 1]);
        $this->post('/checkout', ['address_id' => 'new', 'shipping_method_id' => $ship->id, 'receiver_name' => 'a', 'receiver_mobile' => '09121234567',
            'province' => 'Tehran', 'city' => 'Tehran', 'address' => 'Street 1']);
        $order = Order::firstOrFail();
        $this->assertSame(1, Payment::count());

        $p->update(['price' => 30_000_000]);
        $this->post("/account/orders/{$order->order_number}/pay")->assertSessionHas('error');
        $this->assertSame(1, Payment::count(), 'no new payment at the old price');

        $p->update(['price' => 10_000_000]); // price back: the order is payable again
        $this->post("/account/orders/{$order->order_number}/pay")->assertRedirectContains('/payment/test/');
    }

    // ---- SEC-08: SMS dev mode would write login codes to the log on the live site ----

    public function test_sms_dev_mode_is_ignored_in_production(): void
    {
        Setting::put('sms_dev_mode', '1', 'sms');
        $this->assertTrue(SmsSender::devMode());
        $this->app['env'] = 'production';
        $this->assertFalse(SmsSender::devMode());
        $this->app['env'] = 'testing';
    }

    // ---- SEC-09 / SEC-10: headers, comments on hidden products ----

    public function test_baseline_content_security_policy_header(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    public function test_no_comments_on_inactive_products(): void
    {
        $p = $this->product(['status' => 'draft']);
        $this->actingAs(Customer::create(['mobile' => '09121111111']), 'web')
            ->post("/product/{$p->id}/comment", ['rating' => 5, 'body' => 'spam spam spam'])->assertForbidden();
        $this->assertDatabaseCount('product_comments', 0);
    }

    public function test_uploads_folder_blocks_scripts_on_apache(): void
    {
        $ht = (string) file_get_contents(storage_path('app/public/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', $ht);
        $this->assertMatchesRegularExpression('/svgz\?/', $ht);
    }
}
