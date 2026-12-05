<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Discount;
use App\Models\DiscountTarget;
use App\Models\Product;
use App\Services\DiscountService;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DiscountController extends CrudController
{
    protected string $perm = 'discounts.manage';

    protected function cfg(): array
    {
        $num = fn (string $name, string $label, string $help = '') => ['name' => $name, 'label' => $label, 'type' => 'number', 'rules' => 'nullable|integer|min:1', 'null' => true, 'help' => $help];

        return [
            'model' => Discount::class, 'route' => 'admin.discounts', 'title' => 'کدهای تخفیف', 'single' => 'کد تخفیف', 'search' => ['code', 'title'],
            'filters' => ['is_active' => ['label' => 'همه وضعیت‌ها', 'options' => ['1' => 'فعال', '0' => 'غیرفعال']]],
            'columns' => [
                ['label' => 'کد', 'key' => 'code'], ['label' => 'عنوان', 'key' => 'title'],
                ['label' => 'نوع', 'key' => 'type', 'type' => 'map', 'map' => ['percent' => 'درصدی', 'fixed' => 'مبلغ ثابت']],
                ['label' => 'مقدار', 'key' => 'value', 'type' => 'num'],
                ['label' => 'استفاده‌شده', 'key' => 'used_count', 'type' => 'num'], ['label' => 'سقف کل', 'key' => 'usage_limit', 'type' => 'num'],
                ['label' => 'پایان', 'key' => 'ends_at', 'type' => 'date'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool'],
            ],
            'actions' => [['label' => 'فعال/غیرفعال', 'route' => 'admin.discounts.toggle']],
            'extra_view' => 'admin.discounts._targets',
            'fields' => [
                ['name' => 'code', 'label' => 'کد تخفیف', 'dir' => 'ltr', 'rules' => 'required|string|max:50|regex:/^[A-Za-z0-9_-]+$/|unique:discounts,code,{id}', 'help' => 'فقط حروف انگلیسی، عدد، خط تیره. بزرگ و کوچک بودن حروف فرقی ندارد.'],
                ['name' => 'title', 'label' => 'عنوان (برای شما)', 'rules' => 'required|string|max:255'],
                ['name' => 'type', 'label' => 'نوع تخفیف', 'type' => 'select', 'rules' => 'required|in:percent,fixed', 'options' => ['percent' => 'درصدی', 'fixed' => 'مبلغ ثابت (تومان)']],
                ['name' => 'value', 'label' => 'مقدار (درصد یا تومان)', 'type' => 'number', 'rules' => 'required|integer|min:1'],
                $num('max_discount_amount', 'سقف تخفیف (تومان)', 'برای تخفیف درصدی؛ خالی یعنی بدون سقف'),
                $num('min_order_amount', 'حداقل مبلغ سبد (تومان)'),
                ['name' => 'starts_at', 'label' => 'شروع (شمسی)', 'type' => 'datetime'],
                ['name' => 'ends_at', 'label' => 'پایان (شمسی)', 'type' => 'datetime'],
                $num('usage_limit', 'سقف کل استفاده', 'خالی یعنی نامحدود'),
                $num('usage_limit_per_customer', 'سقف استفاده هر مشتری', 'مثلاً ۱ برای کد یک‌بارمصرف'),
                ['name' => 'used_count', 'label' => 'تعداد استفاده تا الان', 'type' => 'readonly'],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }

    // codes are stored upper case: normalize before the unique check runs
    public function store(Request $r)
    {
        $r->merge(['code' => DiscountService::normalize((string) $r->input('code'))]);

        return parent::store($r);
    }

    public function update(Request $r, int $id)
    {
        $r->merge(['code' => DiscountService::normalize((string) $r->input('code'))]);

        return parent::update($r, $id);
    }

    protected function query($q, Request $r)
    {
        if (in_array($r->query('is_active'), ['0', '1'], true)) {
            $q->where('is_active', $r->query('is_active') === '1');
        }

        return $q;
    }

    protected function extraData(?Model $m): array
    {
        $t = $m ? $m->targets()->get() : collect();
        $ids = fn ($type) => $t->where('target_type', $type)->pluck('target_id')->map(fn ($v) => (int) $v)->all();

        return [
            'allBrands' => Brand::orderBy('name')->get(['id', 'name']),
            'allCategories' => Category::orderBy('name')->get(['id', 'name']),
            'selBrands' => $ids('brand'), 'selCategories' => $ids('category'),
            'selProducts' => implode(', ', $ids('product')),
        ];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        $data['code'] = DiscountService::normalize((string) $data['code']);
        $errors = [];
        if ($data['type'] === 'percent' && $data['value'] > 100) {
            $errors['value'] = 'تخفیف درصدی نمی‌تواند بیشتر از ۱۰۰ باشد.';
        }
        if ($data['starts_at'] && $data['ends_at'] && $data['ends_at'] <= $data['starts_at']) {
            $errors['ends_at'] = 'تاریخ پایان باید بعد از تاریخ شروع باشد.';
        }
        $r->validate([
            'target_brands' => 'nullable|array', 'target_brands.*' => 'integer|exists:brands,id',
            'target_categories' => 'nullable|array', 'target_categories.*' => 'integer|exists:categories,id',
            'target_products' => 'nullable|string|max:2000',
        ]);
        $pids = $this->productIds($r);
        if ($pids && Product::withTrashed()->whereIn('id', $pids)->count() !== count($pids)) {
            $errors['target_products'] = 'بعضی از شناسه‌های کالا پیدا نشدند.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        if (! $m) {
            $data['created_by'] = $this->staffId();
        }

        return $data;
    }

    private function productIds(Request $r): array
    {
        $raw = digits_en((string) $r->input('target_products'));

        return array_values(array_unique(array_map('intval', array_filter(preg_split('/[\s,،]+/u', $raw), 'is_numeric'))));
    }

    protected function saved(Model $m, Request $r, bool $isNew): void
    {
        $old = $m->targets()->get(['target_type', 'target_id'])->map(fn ($t) => $t->target_type.':'.$t->target_id)->sort()->values()->all();
        $rows = [];
        foreach ((array) $r->input('target_brands', []) as $id) {
            $rows[] = ['target_type' => 'brand', 'target_id' => (int) $id];
        }
        foreach ((array) $r->input('target_categories', []) as $id) {
            $rows[] = ['target_type' => 'category', 'target_id' => (int) $id];
        }
        foreach ($this->productIds($r) as $id) {
            $rows[] = ['target_type' => 'product', 'target_id' => $id];
        }
        $new = collect($rows)->map(fn ($t) => $t['target_type'].':'.$t['target_id'])->unique()->sort()->values()->all();
        if ($old === $new) {
            return;
        }
        $m->targets()->delete();
        foreach (collect($rows)->unique(fn ($t) => $t['target_type'].':'.$t['target_id']) as $t) {
            DiscountTarget::create($t + ['discount_id' => $m->id]);
        }
        Audit::log('admin.discounts.targets', $this->staffId(), Discount::class, $m->id, ['targets' => $old], ['targets' => $new]);
    }

    public function toggle(int $id)
    {
        $d = Discount::findOrFail($id);
        $d->update(['is_active' => ! $d->is_active]);
        Audit::log('admin.discounts.toggle', $this->staffId(), Discount::class, $d->id, ['is_active' => ! $d->is_active], ['is_active' => $d->is_active]);

        return back()->with('status', $d->is_active ? 'کد تخفیف فعال شد.' : 'کد تخفیف غیرفعال شد.');
    }
}
