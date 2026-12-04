<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Sample products for local testing only (runs only when APP_ENV=local). */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $brand = Brand::updateOrCreate(['slug' => 'demo-brand'], ['name' => 'برند نمونه', 'is_active' => true]);
        $items = [
            ['مانیتور ۲۴ اینچ نمونه', 'monitor', 8500000, 7600000, 12],
            ['مانیتور ۲۷ اینچ گیمینگ نمونه', 'monitor', 14200000, null, 5],
            ['کیبورد مکانیکی نمونه', 'keyboard-mouse', 2100000, 1790000, 20],
            ['ماوس بی‌سیم نمونه', 'keyboard-mouse', 650000, null, 0],
            ['هارد اکسترنال ۱ ترابایت نمونه', 'accessories', 3900000, 3500000, 8],
            ['رم ۱۶ گیگ DDR4 نمونه', 'pc-parts', 2800000, null, 15],
        ];
        foreach ($items as [$name, $cat, $price, $sale, $stock]) {
            $c = Category::where('slug', $cat)->first();
            if (! $c) {
                continue;
            }
            $slug = 'demo-'.md5($name);
            Product::updateOrCreate(['slug' => $slug], [
                'category_id' => $c->id, 'brand_id' => $brand->id, 'name' => $name, 'sku' => 'DEMO-'.substr(md5($name), 0, 6), 'status' => 'active',
                'short_description' => 'محصول نمونه برای تست', 'description' => "این یک محصول نمونه برای تست سایت است.\nقبل از انتشار حذف شود.",
                'price' => $price, 'sale_price' => $sale, 'sale_ends_at' => $sale ? now()->addDays(3) : null, 'show_sale_timer' => (bool) $sale,
                'stock_quantity' => $stock, 'warranty_months' => 18, 'warranty_provider' => 'گارانتی نمونه', 'warranty_terms' => "گارانتی شامل عیوب تولید است.\nآسیب فیزیکی تحت پوشش نیست.",
                'is_featured' => true,
            ]);
        }
    }
}
