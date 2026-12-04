<?php

namespace App\Http\Controllers\Admin;

use App\Models\UsedItem;
use App\Models\UsedItemImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UsedItemController extends CrudController
{
    protected string $perm = 'used_items.manage';

    protected function cfg(): array
    {
        return [
            'model' => UsedItem::class, 'route' => 'admin.used', 'title' => 'کالای دست دوم', 'single' => 'کالای دست دوم', 'search' => ['name'], 'slug_from' => 'name',
            'extra_view' => 'admin.used._images', 'edit_after_create' => true,
            'columns' => [['label' => 'نام', 'key' => 'name'], ['label' => 'قیمت', 'key' => 'price', 'type' => 'money'], ['label' => 'وضعیت', 'key' => 'status', 'type' => 'map', 'map' => ['active' => 'موجود', 'sold' => 'فروخته شد', 'hidden' => 'مخفی']]],
            'fields' => [
                ['name' => 'name', 'label' => 'نام کالا', 'rules' => 'required|max:200'],
                ['name' => 'condition', 'label' => 'وضعیت ظاهری', 'type' => 'select', 'rules' => 'required|in:like_new,clean,used', 'options' => ['like_new' => 'در حد نو', 'clean' => 'تمیز', 'used' => 'کارکرده']],
                ['name' => 'price', 'label' => 'قیمت (تومان)', 'type' => 'number', 'rules' => 'required|integer|min:0'],
                ['name' => 'status', 'label' => 'وضعیت فروش', 'type' => 'select', 'rules' => 'required|in:active,sold,hidden', 'options' => ['active' => 'موجود', 'sold' => 'فروخته شد', 'hidden' => 'مخفی']],
                ['name' => 'description', 'label' => 'توضیحات کارشناسی', 'type' => 'textarea', 'rows' => 6],
                ['name' => 'warranty_months', 'label' => 'مدت گارانتی (ماه)', 'type' => 'number', 'null' => true, 'rules' => 'nullable|integer|min:0'],
                ['name' => 'warranty_type', 'label' => 'نوع گارانتی (مثلاً گارانتی IT2000)'],
                ['name' => 'warranty_terms', 'label' => 'شرایط گارانتی', 'type' => 'textarea', 'rows' => 4],
            ],
        ];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        if (($data['status'] ?? '') === 'sold' && ! $m?->sold_at) {
            $data['sold_at'] = now();
        }

        return $data;
    }

    protected function saved(Model $m, Request $r, bool $isNew): void
    {
        foreach ((array) $r->input('del_images', []) as $id) {
            if ($im = UsedItemImage::where('used_item_id', $m->id)->find($id)) {
                Storage::disk('public')->delete($im->path);
                $im->delete();
            }
        }
        $next = (int) $m->images()->max('sort_order');
        foreach ((array) $r->file('images', []) as $file) {
            if ($file && $file->isValid() && str_starts_with((string) $file->getMimeType(), 'image/')) {
                UsedItemImage::create(['used_item_id' => $m->id, 'path' => $file->store('used', 'public'), 'sort_order' => ++$next]);
            }
        }
    }
}
