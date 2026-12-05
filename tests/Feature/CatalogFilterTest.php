<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Customer-view tests for the product listing filters (brand, price, attributes, stock)
 * on /search, /category/{slug} and /discounts.
 */
class CatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    private Category $monitors;
    private Category $keyboards;
    private Brand $asus;
    private Brand $lg;
    private Brand $logitech;

    protected function setUp(): void
    {
        parent::setUp();

        $this->monitors = Category::create(['name' => 'مانیتور', 'slug' => 'monitor']);
        $this->keyboards = Category::create(['name' => 'کیبورد', 'slug' => 'keyboard']);
        $this->asus = Brand::create(['name' => 'ایسوس', 'slug' => 'asus']);
        $this->lg = Brand::create(['name' => 'ال‌جی', 'slug' => 'lg']);
        $this->logitech = Brand::create(['name' => 'لاجیتک', 'slug' => 'logitech']);

        // effective prices: 7.6M (on sale), 14.2M, 5M, 2.1M, 650k, 9M (draft: never listed)
        $this->product('asus-24', $this->monitors, $this->asus, 8_500_000, 7_600_000, stock: 3);
        $this->product('asus-27', $this->monitors, $this->asus, 14_200_000, stock: 0);
        $this->product('lg-24', $this->monitors, $this->lg, 5_000_000, stock: 5);
        $this->product('logi-kb', $this->keyboards, $this->logitech, 2_100_000, stock: 2);
        $this->product('logi-mouse', $this->keyboards, $this->logitech, 650_000, stock: 9);
        $this->product('lg-draft', $this->monitors, $this->lg, 9_000_000, status: 'draft');
    }

    private function product(string $slug, Category $cat, Brand $brand, int $price, ?int $sale = null, int $stock = 1, string $status = 'active'): Product
    {
        return Product::create([
            'name' => $slug, 'slug' => $slug, 'category_id' => $cat->id, 'brand_id' => $brand->id,
            'price' => $price, 'sale_price' => $sale, 'stock_quantity' => $stock, 'status' => $status,
        ]);
    }

    /** Slugs of the products shown for a URL, sorted for stable comparison. */
    private function slugs(string $url): array
    {
        $res = $this->get($url)->assertOk();
        $slugs = $res->viewData('products')->getCollection()->pluck('slug')->sort()->values()->all();

        return $slugs;
    }

    /** Brand ids offered as checkboxes in the filter sidebar. */
    private function brandOptions(string $url): array
    {
        return $this->get($url)->viewData('brands')->pluck('id')->sort()->values()->all();
    }

    public function test_brand_filter_shows_only_that_brand(): void
    {
        $this->assertSame(['asus-24', 'asus-27'], $this->slugs('/search?brand[]='.$this->asus->id));
    }

    public function test_several_brands_can_be_selected_together(): void
    {
        $this->assertSame(
            ['asus-24', 'asus-27', 'logi-kb', 'logi-mouse'],
            $this->slugs('/search?brand[]='.$this->asus->id.'&brand[]='.$this->logitech->id)
        );
    }

    public function test_other_brands_stay_selectable_after_choosing_one(): void
    {
        // the old code hid every other brand once one was ticked, so a second brand could not be added
        $all = [$this->asus->id, $this->lg->id, $this->logitech->id];
        $this->assertSame($all, $this->brandOptions('/search?brand[]='.$this->asus->id));
        $this->assertSame($all, $this->brandOptions('/search?max=1000000'));
    }

    public function test_brand_options_follow_the_category(): void
    {
        $this->assertSame([$this->asus->id, $this->lg->id], $this->brandOptions('/category/monitor'));
    }

    public function test_brand_page_link_gets_a_brand_title(): void
    {
        $this->get('/search?brand[]='.$this->lg->id)->assertOk()->assertSee('کالاهای برند ال‌جی');
    }

    public function test_price_minimum_only(): void
    {
        $this->assertSame(['asus-24', 'asus-27', 'lg-24'], $this->slugs('/search?min=5000000'));
    }

    public function test_price_maximum_only(): void
    {
        $this->assertSame(['logi-kb', 'logi-mouse'], $this->slugs('/search?max=2100000'));
    }

    public function test_price_range_uses_the_sale_price_when_a_sale_is_running(): void
    {
        // asus-24 costs 8.5M but sells for 7.6M right now
        $this->assertSame(['asus-24', 'lg-24'], $this->slugs('/search?min=5000000&max=8000000'));
    }

    public function test_expired_sale_uses_the_normal_price(): void
    {
        Product::where('slug', 'asus-24')->update(['sale_ends_at' => now()->subDay()]);
        $this->assertSame(['lg-24'], $this->slugs('/search?min=5000000&max=8000000'));
    }

    public function test_price_range_typed_backwards_is_swapped(): void
    {
        $this->assertSame(['asus-24', 'lg-24'], $this->slugs('/search?min=8000000&max=5000000'));
    }

    public function test_price_accepts_persian_digits_and_separators(): void
    {
        $this->assertSame(['asus-24', 'lg-24'], $this->slugs('/search?min='.urlencode('۵٬۰۰۰٬۰۰۰').'&max='.urlencode('8,000,000')));
        $this->assertSame(['logi-kb', 'logi-mouse'], $this->slugs('/search?max='.urlencode('۲،۱۰۰،۰۰۰')));
    }

    public function test_combining_brand_price_category_and_stock(): void
    {
        $this->assertSame(['asus-24', 'asus-27', 'lg-24'], $this->slugs('/category/monitor'));
        $this->assertSame(['asus-24', 'lg-24'], $this->slugs('/category/monitor?brand[]='.$this->asus->id.'&brand[]='.$this->lg->id.'&max=8000000'));
        $this->assertSame(['asus-24'], $this->slugs('/category/monitor?brand[]='.$this->asus->id.'&stock=1'));
        $this->assertSame([], $this->slugs('/category/monitor?brand[]='.$this->logitech->id));
    }

    public function test_combining_search_text_with_brand_filter(): void
    {
        $this->assertSame(['logi-mouse'], $this->slugs('/search?q=mouse&brand[]='.$this->logitech->id));
        $this->assertSame([], $this->slugs('/search?q=mouse&brand[]='.$this->asus->id));
    }

    public function test_combining_attribute_filter_with_brand(): void
    {
        $size = ProductAttribute::create(['name' => 'سایز', 'category_id' => $this->monitors->id]);
        $size->options()->createMany([['value' => '24'], ['value' => '27']]);
        foreach (['asus-24' => '24', 'asus-27' => '27', 'lg-24' => '24'] as $slug => $v) {
            DB::table('product_attribute_values')->insert(['product_id' => Product::where('slug', $slug)->value('id'), 'attribute_id' => $size->id, 'value' => $v]);
        }

        $this->assertSame(['asus-24', 'lg-24'], $this->slugs("/category/monitor?attr[{$size->id}][]=24"));
        $this->assertSame(['asus-24'], $this->slugs("/category/monitor?attr[{$size->id}][]=24&brand[]=".$this->asus->id));
    }

    public function test_discount_page_respects_filters(): void
    {
        $this->assertSame(['asus-24'], $this->slugs('/discounts?brand[]='.$this->asus->id));
        $this->assertSame([], $this->slugs('/discounts?brand[]='.$this->lg->id));
    }

    public function test_filters_survive_sorting_and_paging_links(): void
    {
        $res = $this->get('/search?brand[]='.$this->asus->id.'&max=9000000');
        $res->assertOk()->assertSee('sort=cheap', false)->assertSee('brand%5B0%5D='.$this->asus->id, false);
        $this->assertSame(['asus-24'], $this->slugs('/search?sort=cheap&brand[]='.$this->asus->id.'&max=9000000'));
    }

    public function test_junk_input_never_breaks_the_page(): void
    {
        foreach (['/search?brand[]=abc', '/search?brand=x', '/search?brand[][]=1', '/search?min[]=1', '/search?max=abc',
            '/search?q[]=x', '/search?attr=x', '/search?attr[x][]=1', '/search?sort[]=cheap', '/search?min=99999999999999999999'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertCount(5, $this->slugs('/search?brand[]=abc'));
    }

    public function test_filter_form_is_usable_on_mobile_and_accessible(): void
    {
        $this->get('/search?brand[]='.$this->asus->id)->assertOk()
            ->assertSee('id="filters"', false)
            ->assertSee('data-filter-open', false)
            ->assertSee('حداقل قیمت به تومان')
            ->assertSee('حداکثر قیمت به تومان')
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('حذف فیلترها');
    }
}
