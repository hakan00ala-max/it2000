<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Built-in favicon set in public/, linked from the shop, admin and staff login layouts. */
class FaviconTest extends TestCase
{
    use RefreshDatabase;

    private const FILES = ['favicon.ico', 'favicon.svg', 'favicon-16x16.png', 'favicon-32x32.png',
        'apple-touch-icon.png', 'android-chrome-192x192.png', 'android-chrome-512x512.png', 'site.webmanifest'];

    public function test_icon_files_exist_and_are_not_empty(): void
    {
        foreach (self::FILES as $f) {
            $this->assertGreaterThan(0, @filesize(public_path($f)), "$f missing or empty");
        }
        foreach ([16 => 'favicon-16x16.png', 32 => 'favicon-32x32.png', 180 => 'apple-touch-icon.png', 192 => 'android-chrome-192x192.png', 512 => 'android-chrome-512x512.png'] as $px => $f) {
            $this->assertSame([$px, $px], array_slice(getimagesize(public_path($f)), 0, 2), $f);
        }
        $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true);
        $this->assertSame('IT2000', $manifest['short_name']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_shop_links_the_built_in_icons(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('favicon-32x32.png', $html);
        $this->assertStringContainsString('favicon.ico', $html);
        $this->assertStringContainsString('rel="apple-touch-icon"', $html);
        $this->assertStringContainsString('rel="manifest"', $html);
        $this->assertMatchesRegularExpression('/<img class="logo-mark" src="[^"]*favicon\.svg/', $html); // header + footer logo mark
    }

    public function test_admin_pages_link_the_icons(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);

        $this->get(route('staff.login'))->assertOk()->assertSee('favicon-32x32.png', false);
        $this->actingAsStaff($admin)->get(route('staff.dashboard'))->assertOk()->assertSee('favicon-32x32.png', false)->assertSee('class="brand-mark"', false);
    }

    public function test_uploaded_favicon_overrides_the_built_in_one(): void
    {
        Setting::put('favicon', 'branding/my-icon.png', 'branding');
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('branding/my-icon.png', $html);
        $this->assertStringNotContainsString('favicon-32x32.png', $html);
        $this->assertStringContainsString('rel="apple-touch-icon"', $html);
    }
}
