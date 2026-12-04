<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;

class BrandController extends CrudController
{
    protected string $perm = 'categories.manage';

    protected function cfg(): array
    {
        return [
            'model' => Brand::class, 'route' => 'admin.brands', 'title' => 'برندها', 'single' => 'برند', 'search' => ['name'],
            'order' => ['sort_order', 'asc'], 'slug_from' => 'name',
            'columns' => [['label' => 'نام', 'key' => 'name'], ['label' => 'لوگو', 'key' => 'logo', 'type' => 'image'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool']],
            'fields' => [
                ['name' => 'name', 'label' => 'نام برند', 'rules' => 'required|max:100'],
                ['name' => 'logo', 'label' => 'لوگو', 'type' => 'image', 'dir' => 'brands'],
                ['name' => 'sort_order', 'label' => 'ترتیب نمایش', 'type' => 'number', 'default' => 0],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }

    protected function deleting($m): ?string
    {
        return $m->products()->exists() ? 'این برند محصول دارد؛ به‌جای حذف، آن را غیرفعال کنید.' : null;
    }
}
