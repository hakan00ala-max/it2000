<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends CrudController
{
    protected string $perm = 'products.view';
    private ?array $before = null;

    public function callAction($method, $parameters)
    {
        if (in_array($method, ['create', 'store', 'edit', 'update', 'destroy'], true)) {
            abort_unless(staff_can('products.edit'), 403, 'اجازه ویرایش محصولات را ندارید.');
        }

        return parent::callAction($method, $parameters);
    }

    protected function cfg(): array
    {
        $cols = [
            ['label' => 'نام', 'key' => 'name'], ['label' => 'دسته', 'key' => 'category.name'],
            ['label' => 'قیمت', 'key' => 'price', 'type' => 'money'], ['label' => 'قیمت تخفیفی', 'key' => 'sale_price', 'type' => 'money'],
            ['label' => 'موجودی', 'key' => 'stock_quantity', 'type' => 'num'],
            ['label' => 'وضعیت', 'key' => 'status', 'type' => 'map', 'map' => ['draft' => 'پیش‌نویس', 'active' => 'فعال', 'archived' => 'بایگانی']],
        ];

        return [
            'model' => Product::class, 'route' => 'admin.products', 'title' => 'محصولات', 'single' => 'محصول', 'search' => ['name', 'sku'], 'with' => ['category'],
            'slug_from' => 'name', 'edit_after_create' => true, 'extra_view' => 'admin.products._extra', 'after_view' => 'admin.products._history',
            'columns' => $cols, 'can_create' => staff_can('products.edit'),
            'filters' => [
                'status' => ['label' => 'همه وضعیت‌ها', 'options' => ['draft' => 'پیش‌نویس', 'active' => 'فعال', 'archived' => 'بایگانی']],
                'category' => ['label' => 'همه دسته‌ها', 'options' => Category::orderBy('name')->pluck('name', 'id')->all()],
                'stock' => ['label' => 'موجودی', 'options' => ['low' => 'کم‌موجود', 'zero' => 'ناموجود']],
            ],
            'fields' => $this->fieldList(),
        ];
    }

    private function fieldList(): array
    {
        $canPrice = staff_can('products.edit_price');
        $f = [
            ['name' => 'name', 'label' => 'نام محصول', 'rules' => 'required|max:250'],
            ['name' => 'sku', 'label' => 'کد کالا (SKU)', 'dir' => 'ltr', 'rules' => 'nullable|max:60|unique:products,sku,{id}'],
            ['name' => 'category_id', 'label' => 'دسته', 'type' => 'select', 'rules' => 'required|exists:categories,id', 'options' => fn () => Category::orderBy('name')->pluck('name', 'id')->all()],
            ['name' => 'brand_id', 'label' => 'برند', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => ['' => '— بدون برند —'] + Brand::orderBy('name')->pluck('name', 'id')->all()],
            ['name' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'rules' => 'required|in:draft,active,archived', 'options' => ['draft' => 'پیش‌نویس (نمایش داده نمی‌شود)', 'active' => 'فعال', 'archived' => 'بایگانی']],
            ['name' => 'short_description', 'label' => 'توضیح کوتاه', 'type' => 'textarea', 'rows' => 2],
            ['name' => 'description', 'label' => 'توضیحات کامل', 'type' => 'textarea', 'rows' => 8],
        ];
        if ($canPrice) {
            $f[] = ['name' => 'price', 'label' => 'قیمت (تومان)', 'type' => 'number', 'rules' => 'required|integer|min:0'];
            if (staff_can('products.view_cost')) {
                $f[] = ['name' => 'cost_price', 'label' => 'قیمت خرید (فقط مدیران)', 'type' => 'number', 'null' => true, 'rules' => 'nullable|integer|min:0'];
            }
            $f[] = ['name' => 'sale_price', 'label' => 'قیمت با تخفیف (خالی = بدون تخفیف)', 'type' => 'number', 'null' => true, 'rules' => 'nullable|integer|min:0'];
            $f[] = ['name' => 'sale_starts_at', 'label' => 'شروع تخفیف (شمسی، اختیاری)', 'type' => 'datetime'];
            $f[] = ['name' => 'sale_ends_at', 'label' => 'پایان تخفیف (شمسی، اختیاری)', 'type' => 'datetime'];
            $f[] = ['name' => 'show_sale_timer', 'label' => 'تایمر معکوس تخفیف نمایش داده شود', 'type' => 'checkbox'];
        } else {
            $f[] = ['name' => 'price', 'label' => 'قیمت (فقط مدیریت می‌تواند تغییر دهد)', 'type' => 'readonly'];
        }
        array_push($f,
            ['name' => 'stock_quantity', 'label' => 'موجودی انبار', 'type' => 'number', 'rules' => 'required|integer|min:0'],
            ['name' => 'low_stock_threshold', 'label' => 'هشدار کم‌موجودی از تعداد', 'type' => 'number', 'null' => true, 'rules' => 'nullable|integer|min:0'],
            ['name' => 'warranty_months', 'label' => 'مدت گارانتی (ماه)', 'type' => 'number', 'null' => true, 'rules' => 'nullable|integer|min:0|max:240'],
            ['name' => 'warranty_provider', 'label' => 'شرکت گارانتی‌دهنده'],
            ['name' => 'warranty_terms', 'label' => 'شرایط گارانتی (هر خط یک بند)', 'type' => 'textarea', 'rows' => 4],
            ['name' => 'is_sellable', 'label' => 'قابل خرید', 'type' => 'checkbox', 'default' => true],
            ['name' => 'is_featured', 'label' => 'نمایش در محصولات ویژه صفحه اول', 'type' => 'checkbox'],
            ['name' => 'allow_share', 'label' => 'دکمه اشتراک‌گذاری فعال باشد', 'type' => 'checkbox', 'default' => true],
            ['name' => 'allow_comments', 'label' => 'ثبت نظر مشتریان فعال باشد', 'type' => 'checkbox', 'default' => true],
        );

        return $f;
    }

    protected function query($q, Request $r)
    {
        if ($r->filled('status')) {
            $q->where('status', $r->query('status'));
        }
        if ($r->filled('category')) {
            $q->where('category_id', (int) $r->query('category'));
        }
        if ($r->query('stock') === 'zero') {
            $q->where('stock_quantity', '<=', 0);
        } elseif ($r->query('stock') === 'low') {
            $q->where('stock_quantity', '>', 0)->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [(int) setting('low_stock_default', 3)]);
        }

        return $q;
    }

    protected function extraData(?Model $m): array
    {
        $attrs = collect();
        $values = [];
        if ($m && $m->exists) {
            $attrs = ProductAttribute::with('options')->where(fn ($w) => $w->whereNull('category_id')->orWhere('category_id', $m->category_id))->orderBy('sort_order')->get();
            $values = DB::table('product_attribute_values')->where('product_id', $m->id)->pluck('value', 'attribute_id')->all();
            $m->load('images');
        }

        return ['attrs' => $attrs, 'attrValues' => $values,
            'priceHistory' => $m?->exists ? PriceHistory::with('staff')->where('product_id', $m->id)->latest('id')->limit(15)->get() : collect(),
            'stockHistory' => $m?->exists ? StockMovement::where('product_id', $m->id)->latest('id')->limit(15)->get() : collect()];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        $this->before = $m ? $m->only(['price', 'sale_price', 'stock_quantity']) : null;

        if (! staff_can('products.edit_price')) {
            unset($data['price'], $data['sale_price'], $data['cost_price'], $data['sale_starts_at'], $data['sale_ends_at'], $data['show_sale_timer']);
            if (! $m) {
                $data['price'] = 0;
                $data['status'] = 'draft';
            }
        } else {
            $price = (int) ($data['price'] ?? $m?->price ?? 0);
            if (! empty($data['sale_price']) && (int) $data['sale_price'] >= $price) {
                throw ValidationException::withMessages(['sale_price' => 'قیمت تخفیفی باید کمتر از قیمت اصلی باشد.']);
            }
            if (! empty($data['sale_starts_at']) && ! empty($data['sale_ends_at']) && $data['sale_ends_at'] <= $data['sale_starts_at']) {
                throw ValidationException::withMessages(['sale_ends_at' => 'پایان تخفیف باید بعد از شروع باشد.']);
            }
            if (empty($data['sale_price'])) {
                $data['sale_price'] = null;
            }
        }
        if (! staff_can('products.view_cost')) {
            unset($data['cost_price']);
        }

        return $data;
    }

    protected function saved(Model $m, Request $r, bool $isNew): void
    {
        $b = $this->before;
        if (! $isNew && $b && (((int) $b['price']) !== (int) $m->price || ((int) ($b['sale_price'] ?? 0)) !== (int) ($m->sale_price ?? 0))) {
            $old = max(1, (int) $b['price']);
            PriceHistory::create(['product_id' => $m->id, 'old_price' => $b['price'], 'new_price' => $m->price, 'old_sale_price' => $b['sale_price'], 'new_sale_price' => $m->sale_price,
                'change_percent' => round(($m->price - $b['price']) / $old * 100, 2), 'changed_by' => $this->staffId(), 'created_at' => now()]);
        }
        $oldStock = $b ? (int) $b['stock_quantity'] : 0;
        if ($isNew ? $m->stock_quantity > 0 : $oldStock !== (int) $m->stock_quantity) {
            StockMovement::create(['product_id' => $m->id, 'change' => $m->stock_quantity - $oldStock, 'quantity_after' => $m->stock_quantity, 'reason' => 'manual', 'staff_id' => $this->staffId(), 'created_at' => now()]);
        }

        // images
        foreach ((array) $r->input('del_images', []) as $id) {
            if ($im = ProductImage::where('product_id', $m->id)->find($id)) {
                Storage::disk('public')->delete($im->path);
                $im->delete();
            }
        }
        $next = (int) ProductImage::where('product_id', $m->id)->max('sort_order');
        foreach ((array) $r->file('images', []) as $file) {
            if ($file && $file->isValid() && str_starts_with((string) $file->getMimeType(), 'image/')) {
                ProductImage::create(['product_id' => $m->id, 'path' => $file->store('products', 'public'), 'alt' => $m->name, 'sort_order' => ++$next, 'is_main' => false]);
            }
        }
        $imgs = ProductImage::where('product_id', $m->id)->orderBy('sort_order')->get();
        if ($imgs->isNotEmpty()) {
            $mainId = (int) $r->input('main_image');
            $main = $imgs->firstWhere('id', $mainId) ?? $imgs->firstWhere('is_main', true) ?? $imgs->first();
            ProductImage::where('product_id', $m->id)->update(['is_main' => false]);
            $main->update(['is_main' => true]);
        }

        // attribute values
        if (is_array($r->input('attr'))) {
            DB::table('product_attribute_values')->where('product_id', $m->id)->delete();
            foreach ($r->input('attr') as $aid => $val) {
                $val = trim(strip_tags((string) $val));
                if ($val !== '') {
                    DB::table('product_attribute_values')->insert(['product_id' => $m->id, 'attribute_id' => (int) $aid, 'value' => $val]);
                }
            }
        }
    }

    protected function deleting(Model $m): ?string
    {
        return null; // soft delete keeps old orders intact
    }
}
