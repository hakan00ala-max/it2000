<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Support\Mobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function category(Request $r, string $slug)
    {
        $cat = Category::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $ids = Category::where('parent_id', $cat->id)->pluck('id')->push($cat->id);

        return $this->listing($r, Product::whereIn('category_id', $ids), $cat->name, $cat);
    }

    public function search(Request $r)
    {
        $q = self::text($r->input('q'));
        $base = Product::query();
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $base->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('short_description', 'like', $like));
        }

        return $this->listing($r, $base, $q !== '' ? 'نتایج جستجو: '.$q : 'همه کالاها');
    }

    public function discounts(Request $r)
    {
        return $this->listing($r, Product::onSale(), 'تخفیف‌های ویژه');
    }

    public function brands()
    {
        return view('shop.brands', ['brands' => Brand::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()]);
    }

    private function listing(Request $r, $base, string $title, ?Category $cat = null)
    {
        $eff = '(CASE WHEN '.Product::saleSql().' THEN products.sale_price ELSE products.price END)';
        $now = [now(), now()];

        // Brands on offer are taken from the page context (category / search text) BEFORE any filter
        // is applied, so picking one brand does not hide the others and several can be combined.
        $brandIds = (clone $base)->active()->whereNotNull('brand_id')->distinct()->pluck('brand_id');

        $q = (clone $base)->active()->withEffective()->with(['images', 'brand', 'category']);

        $selectedBrands = self::ids($r->input('brand'));
        if ($selectedBrands) {
            $q->whereIn('products.brand_id', $selectedBrands);
        }

        [$min, $max] = [self::price($r->input('min')), self::price($r->input('max'))];
        if ($min && $max && $min > $max) {
            [$min, $max] = [$max, $min]; // customer typed the range backwards
        }
        if ($min) {
            $q->whereRaw("$eff >= ?", [...$now, $min]);
        }
        if ($max) {
            $q->whereRaw("$eff <= ?", [...$now, $max]);
        }
        foreach ((array) $r->input('attr', []) as $attrId => $vals) {
            $vals = array_values(array_filter(array_map('strval', array_filter((array) $vals, 'is_scalar')), 'strlen'));
            if ($vals && (int) $attrId > 0) {
                $q->whereIn('products.id', DB::table('product_attribute_values')->select('product_id')->where('attribute_id', (int) $attrId)->whereIn('value', $vals));
            }
        }
        if ($r->boolean('stock')) {
            $q->where('stock_quantity', '>', 0)->where('is_sellable', true);
        }

        $sort = in_array($r->input('sort'), ['discount', 'newest', 'popular', 'cheap', 'expensive'], true) ? $r->input('sort') : 'discount';
        match ($sort) {
            'newest' => $q->orderByDesc('products.id'),
            'popular' => $q->orderByDesc('view_count')->orderByDesc('products.id'),
            'cheap' => $q->orderByRaw("$eff ASC", $now),
            'expensive' => $q->orderByRaw("$eff DESC", $now),
            default => $q->orderByRaw('(CASE WHEN '.Product::saleSql().' THEN 0 ELSE 1 END) ASC', $now)
                ->orderByRaw('(CASE WHEN '.Product::saleSql().' THEN (products.price - products.sale_price) * 1.0 / products.price ELSE 0 END) DESC', $now)
                ->orderByDesc('products.id'),
        };

        $attrs = ProductAttribute::with('options')->where('is_filterable', true)
            ->when($cat, fn ($w) => $w->where(fn ($x) => $x->whereNull('category_id')->orWhere('category_id', $cat->id)), fn ($w) => $w->whereNull('category_id'))
            ->orderBy('sort_order')->get()->filter(fn ($a) => $a->options->count());

        $brands = Brand::whereIn('id', $brandIds->merge($selectedBrands)->unique())->where('is_active', true)->orderBy('name')->get();
        if (! $cat && self::text($r->input('q')) === '' && $selectedBrands && $title === 'همه کالاها') {
            $names = $brands->whereIn('id', $selectedBrands)->pluck('name');
            if ($names->isNotEmpty()) {
                $title = 'کالاهای برند '.$names->implode('، ');
            }
        }

        return view('shop.listing', [
            'title' => $title, 'sort' => $sort, 'products' => $q->paginate(24)->withQueryString(),
            'brands' => $brands, 'attributes' => $attrs,
            'selectedBrands' => $selectedBrands, 'min' => $min, 'max' => $max, 'q' => self::text($r->input('q')),
        ]);
    }

    /** A query value as trimmed text; arrays and other junk (e.g. ?q[]=x) become ''. */
    private static function text($v): string
    {
        return is_string($v) ? trim($v) : '';
    }

    /** Positive integer ids from a query value that may be a scalar or an array. */
    private static function ids($v): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($x) => is_scalar($x) ? (int) Mobile::digits((string) $x) : 0,
            (array) $v
        ), fn ($x) => $x > 0)));
    }

    /** Price in toman from user input: accepts Persian/Arabic digits and any thousands separator (, ٬ ، space). */
    private static function price($v): ?int
    {
        if (! is_scalar($v)) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', Mobile::digits((string) $v));
        if ($digits === '' || strlen($digits) > 15) {
            return null;
        }

        return (int) $digits ?: null;
    }
}
