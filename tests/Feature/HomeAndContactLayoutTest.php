<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Home "discounted products" band, faint footer credit and the contact-page map. */
class HomeAndContactLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $slug, ?int $sale): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'monitor'], ['name' => 'مانیتور', 'is_active' => true, 'show_in_menu' => true]);
        $brand = Brand::firstOrCreate(['slug' => 'asus'], ['name' => 'ایسوس', 'is_active' => true]);

        return Product::create(['name' => $slug, 'slug' => $slug, 'sku' => $slug, 'category_id' => $cat->id, 'brand_id' => $brand->id,
            'status' => 'active', 'price' => 1_000_000, 'sale_price' => $sale, 'stock_quantity' => 3]);
    }

    public function test_home_shows_discounted_products_under_categories(): void
    {
        $this->product('on-sale', 900_000);
        $this->product('full-price', null);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="h-sale"', $html);
        $this->assertLessThan(strpos($html, 'id="h-sale"'), strpos($html, 'id="h-cats"'));
        $band = substr($html, strpos($html, 'id="h-sale"'), strpos($html, 'class="trust"') - strpos($html, 'id="h-sale"'));
        $this->assertStringContainsString('on-sale', $band);
        $this->assertStringNotContainsString('full-price', $band);
    }

    public function test_home_category_row_has_scroll_arrows_and_dots(): void
    {
        $this->product('any', null);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-scroller-track', $html);
        $this->assertStringContainsString('data-scroll="prev"', $html);
        $this->assertStringContainsString('data-scroll="next"', $html);
        $this->assertStringContainsString('aria-controls="cat-grid"', $html);
        $this->assertStringContainsString('data-scroller-dots', $html);
        // the nav starts hidden; shop.js reveals it only when the row actually overflows
        $this->assertMatchesRegularExpression('/class="scroll-nav"[^>]*hidden/', $html);
    }

    public function test_home_hides_the_discount_band_when_nothing_is_on_sale(): void
    {
        $this->product('full-price', null);
        $this->get('/')->assertOk()->assertDontSee('id="h-sale"', false);
    }

    public function test_footer_credit_is_kept_but_marked_as_faint(): void
    {
        $this->get('/')->assertOk()->assertSee('class="ftr-credit"', false)->assertSee('Meisam.A');
    }

    public function test_stylesheets_carry_a_cache_busting_version(): void
    {
        $v = filemtime(public_path('css/shop.css'));
        $this->get('/')->assertOk()->assertSee('css/shop.css?v='.$v, false);
    }

    public function test_contact_map_section_shows_address_and_route_buttons(): void
    {
        Setting::put('address', 'تهران، خیابان ولیعصر', 'general');
        Setting::put('map_neshan', 'https://neshan.org/maps/@35.7,51.4,16z', 'general');
        $this->get('/contact')->assertOk()
            ->assertSee('class="map-sec"', false)
            ->assertSee('class="map-info"', false)
            ->assertSee('data-track="map_neshan"', false);
    }

    public function test_contact_map_falls_back_to_the_store_area_from_the_address(): void
    {
        Setting::put('address', 'تهران، خیابان ولیعصر، طبقه دوم، واحد ۵', 'general');
        $html = $this->get('/contact')->assertOk()->getContent();

        $this->assertStringContainsString('<iframe src="https://maps.google.com/maps?q='.rawurlencode('تهران، خیابان ولیعصر').'&amp;', $html);
        $this->assertStringNotContainsString(rawurlencode('واحد'), $html);
    }

    public function test_contact_map_uses_the_admin_setting_and_ignores_foreign_links(): void
    {
        Setting::put('map_embed', 'https://www.google.com/maps/embed?pb=!1m18!abc', 'general');
        $this->get('/contact')->assertOk()->assertSee('src="https://www.google.com/maps/embed?pb=!1m18!abc"', false);

        Setting::put('map_embed', 'https://evil.example/maps/embed?x=1', 'general');
        Setting::put('address', '', 'general');
        $this->get('/contact')->assertOk()->assertDontSee('<iframe', false);
    }

    public function test_admin_can_paste_google_iframe_code_and_only_src_is_saved(): void
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);

        $this->actingAsStaff($admin)->post('/admin/settings/general', [
            'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!xyz&amp;hl=fa" width="600" height="450"></iframe>',
        ])->assertSessionHasNoErrors();

        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18!xyz&hl=fa', Setting::get('map_embed'));
    }
}
