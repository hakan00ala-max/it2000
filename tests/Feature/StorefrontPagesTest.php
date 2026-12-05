<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Every main storefront page must open for a guest:
 * - on a brand-new, empty database (no seed data at all),
 * - on a database with some products,
 * - and even when part of the shared layout data cannot be loaded
 *   (this is what caused "Undefined variable $navCategories" on the home page).
 */
class StorefrontPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/', '/search', '/discounts', '/brands', '/cart', '/contact', '/licenses', '/used', '/blog', '/login'];

    public function test_main_pages_open_on_an_empty_database(): void
    {
        foreach (self::PAGES as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_main_pages_open_with_products_and_show_the_menu(): void
    {
        $cat = Category::create(['name' => 'مانیتور', 'slug' => 'monitor', 'is_active' => true, 'show_in_menu' => true]);
        $brand = Brand::create(['name' => 'ایسوس', 'slug' => 'asus', 'is_active' => true]);
        Product::create([
            'category_id' => $cat->id, 'brand_id' => $brand->id, 'name' => 'مانیتور تست', 'slug' => 'test-monitor', 'sku' => 'T1',
            'status' => 'active', 'price' => 5_000_000, 'sale_price' => 4_500_000, 'stock_quantity' => 3,
        ]);

        foreach ([...self::PAGES, '/category/monitor', '/product/test-monitor'] as $url) {
            $this->get($url)->assertOk();
        }
        // the category appears in the header menu, which comes from the shared layout data
        $this->get('/')->assertOk()->assertSee('href="'.route('category.show', 'monitor').'"', false);
        $this->get('/product/test-monitor')->assertOk()->assertSee('مانیتور تست');
    }

    public function test_home_page_still_opens_when_layout_data_cannot_be_loaded(): void
    {
        // simulate an incomplete/old database: some tables the layout reads are missing
        Schema::drop('menu_items');
        Schema::drop('licenses');

        $this->get('/')->assertOk()->assertSee('it2000', false);
        $this->get('/cart')->assertOk();
    }

    public function test_home_page_opens_even_without_the_settings_table(): void
    {
        // before the fix, a missing settings table made the layout skip ALL its data,
        // which is exactly the "Undefined variable $navCategories" error
        Schema::drop('settings');
        cache()->flush();

        $this->get('/')->assertOk()->assertSee('it2000', false);
    }
}
