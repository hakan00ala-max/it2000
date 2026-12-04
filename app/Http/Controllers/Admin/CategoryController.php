<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;

class CategoryController extends CrudController
{
    protected string $perm = 'categories.manage';

    protected function cfg(): array
    {
        return [
            'model' => Category::class, 'route' => 'admin.categories', 'title' => 'دسته‌ها', 'single' => 'دسته', 'search' => ['name'],
            'order' => ['sort_order', 'asc'], 'slug_from' => 'name', 'with' => ['parent'],
            'columns' => [['label' => 'نام', 'key' => 'name'], ['label' => 'دسته مادر', 'key' => 'parent.name'], ['label' => 'در منو', 'key' => 'show_in_menu', 'type' => 'bool'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool']],
            'fields' => [
                ['name' => 'name', 'label' => 'نام دسته', 'rules' => 'required|max:100'],
                ['name' => 'parent_id', 'label' => 'دسته مادر', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => ['' => '— بدون مادر —'] + Category::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'image', 'label' => 'تصویر', 'type' => 'image', 'dir' => 'categories'],
                ['name' => 'sort_order', 'label' => 'ترتیب نمایش', 'type' => 'number', 'default' => 0],
                ['name' => 'show_in_menu', 'label' => 'نمایش در منوی سایت', 'type' => 'checkbox', 'default' => true],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }

    protected function deleting($m): ?string
    {
        return \App\Models\Product::where('category_id', $m->id)->exists() ? 'این دسته محصول دارد؛ آن را غیرفعال کنید.' : null;
    }
}
