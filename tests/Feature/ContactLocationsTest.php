<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Contact page and footer: a second address, each with its own title, phone and working hours. */
class ContactLocationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_address_is_hidden_until_it_has_an_address_or_phone(): void
    {
        Setting::put('address', 'تهران، خیابان ولیعصر', 'general');
        Setting::put('address2_title', 'انبار تحویل کالا', 'general');

        $this->get('/contact')->assertOk()->assertDontSee('انبار تحویل کالا')->assertDontSee('id="loc-2"', false);
    }

    public function test_each_address_shows_its_own_title_phone_and_hours(): void
    {
        foreach (['address_title' => 'دفتر مرکزی', 'address' => 'تهران، خیابان ولیعصر', 'phone' => '021-41603', 'working_hours' => 'شنبه تا چهارشنبه ۹ تا ۱۸',
            'address2_title' => 'انبار تحویل کالا', 'address2' => 'تهران، جاده مخصوص کرج', 'phone2' => '021-44556677', 'working_hours2' => 'شنبه تا پنجشنبه ۸ تا ۱۶',
            'map2_neshan' => 'https://neshan.org/maps/@35.6,51.2,16z'] as $k => $val) {
            Setting::put($k, $val, 'general');
        }

        $html = $this->get('/contact')->assertOk()->getContent();
        $main = substr($html, strpos($html, '<main'));
        $first = strpos($main, 'id="loc-1"');
        $second = strpos($main, 'id="loc-2"');
        $this->assertNotFalse($first);
        $this->assertNotFalse($second);
        $card1 = substr($main, $first, $second - $first);
        $card2 = substr($main, $second, strpos($main, '</section>', $second) - $second);

        $this->assertStringContainsString('دفتر مرکزی', $card1);
        $this->assertStringContainsString('شنبه تا چهارشنبه ۹ تا ۱۸', $card1);
        $this->assertStringContainsString('tel:02141603', $card1);
        $this->assertStringContainsString('انبار تحویل کالا', $card2);
        $this->assertStringContainsString('جاده مخصوص کرج', $card2);
        $this->assertStringContainsString('شنبه تا پنجشنبه ۸ تا ۱۶', $card2);
        $this->assertStringContainsString('tel:02144556677', $card2);
        $this->assertStringContainsString('data-track="map_neshan"', $card2);
        $this->assertStringNotContainsString('tel:02141603', $card2);

        // one map per address
        $this->assertStringContainsString('id="h-map-1"', $html);
        $this->assertStringContainsString('id="h-map-2"', $html);
        $this->assertStringContainsString(rawurlencode('تهران، جاده مخصوص کرج'), $html);

        // footer lists both, each under its title
        $footer = substr($html, strpos($html, '<footer'));
        $this->assertStringContainsString('دفتر مرکزی', $footer);
        $this->assertStringContainsString('انبار تحویل کالا', $footer);
        $this->assertStringContainsString('tel:02144556677', $footer);
        $this->assertStringContainsString('شنبه تا پنجشنبه ۸ تا ۱۶', $footer);
    }

    public function test_single_address_keeps_the_company_heading(): void
    {
        Setting::put('company', 'تامین اندیشه میهن', 'general');
        Setting::put('address', 'تهران، خیابان ولیعصر', 'general');

        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('<h2 class="h2" id="loc-1">تامین اندیشه میهن</h2>', $html);
        $this->assertStringContainsString('موقعیت ما روی نقشه', $html);
    }

    public function test_admin_saves_the_second_address(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);

        $this->actingAsStaff($admin)->get('/admin/settings')->assertOk()->assertSee('name="address2_title"', false)->assertSee('name="working_hours2"', false);

        $this->actingAsStaff($admin)->post('/admin/settings/general', [
            'address_title' => 'دفتر مرکزی', 'address2_title' => 'انبار تحویل کالا', 'address2' => 'کرج', 'phone2' => '026-1234',
            'working_hours2' => '۸ تا ۱۶', 'map2_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m2!w"></iframe>',
        ])->assertSessionHasNoErrors();

        $this->assertSame('انبار تحویل کالا', Setting::get('address2_title'));
        $this->assertSame('026-1234', Setting::get('phone2'));
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m2!w', Setting::get('map2_embed'));

        $this->actingAsStaff($admin)->post('/admin/settings/general', ['map2_balad' => 'javascript:alert(1)'])->assertSessionHasErrors('map2_balad');
    }

    public function test_second_map_can_be_hidden_from_settings(): void
    {
        Setting::put('address', 'تهران، خیابان ولیعصر', 'general');
        Setting::put('address2', 'کرج، جاده مخصوص', 'general');
        $this->get('/contact')->assertOk()->assertSee('id="h-map-2"', false);

        Setting::put('map2_show', '0', 'general');
        $this->get('/contact')->assertOk()->assertSee('id="h-map-1"', false)->assertDontSee('id="h-map-2"', false)
            ->assertSee('id="loc-2"', false); // the address card itself stays
    }

    public function test_address_without_city_or_street_gets_no_world_map(): void
    {
        Setting::put('address', 'تهران، خیابان ولیعصر', 'general');
        Setting::put('address2', 'طبقه همکف تجاری دوم واحد ۷۰۲۱', 'general');

        $this->get('/contact')->assertOk()->assertSee('id="loc-2"', false)->assertDontSee('id="h-map-2"', false);
        $this->assertNull(map_embed_url(null, 'طبقه همکف، واحد ۲'));
        $this->assertSame('https://maps.google.com/maps?q='.rawurlencode('تهران، ولیعصر').'&z=15&hl=fa&output=embed', map_embed_url(null, 'تهران، ولیعصر، طبقه ۲'));
    }

    public function test_admin_can_turn_off_the_second_map(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);

        // both maps are on by default
        $this->actingAsStaff($admin)->get('/admin/settings')->assertOk()
            ->assertSee('name="map2_show" value="1" id="c_map2_show" checked', false);

        $this->actingAsStaff($admin)->post('/admin/settings/general', ['map_show' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('1', Setting::get('map_show'));
        $this->assertSame('0', Setting::get('map2_show'));
    }

    public function test_map_falls_back_to_coordinates_in_the_balad_link(): void
    {
        Setting::put('address', 'تهران، خیابان ولیعصر', 'general');
        Setting::put('address2', 'طبقه همکف تجاری دوم واحد ۷۰۲۱', 'general');
        Setting::put('map2_google', 'https://maps.app.goo.gl/QvzeRJnFHRaf', 'general');
        Setting::put('map2_balad', 'https://balad.ir/location?latitude=35.707123&longitude=51.405456&zoom=16.5', 'general');

        $this->get('/contact')->assertOk()->assertSee('id="h-map-2"', false)
            ->assertSee('src="https://maps.google.com/maps?q='.rawurlencode('35.707123,51.405456').'&amp;z=15', false);
    }

    public function test_coordinates_are_read_from_common_map_links(): void
    {
        $this->assertSame('35.7,51.4', map_link_coords(['https://neshan.org/maps/@35.7,51.4,16z']));
        $this->assertSame('35.71,51.41', map_link_coords(['https://www.google.com/maps?q=35.71,51.41']));
        $this->assertNull(map_link_coords(['https://maps.app.goo.gl/abc', 'https://nshn.ir/xyz', null, 'javascript:alert(1)']));
        $this->assertNull(map_link_coords(['https://balad.ir/location?latitude=999&longitude=51']));
    }
}
