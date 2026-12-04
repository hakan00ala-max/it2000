<?php

namespace App\Http\Controllers\Admin;

use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\ProductAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AttributeController extends CrudController
{
    protected string $perm = 'categories.manage';

    protected function cfg(): array
    {
        return [
            'model' => ProductAttribute::class, 'route' => 'admin.attributes', 'title' => 'ویژگی‌های محصول', 'single' => 'ویژگی', 'search' => ['name'], 'with' => ['category'],
            'order' => ['sort_order', 'asc'],
            'columns' => [['label' => 'نام', 'key' => 'name'], ['label' => 'دسته', 'key' => 'category.name'], ['label' => 'نوع', 'key' => 'type', 'type' => 'map', 'map' => ['text' => 'متن', 'number' => 'عدد', 'select' => 'انتخابی']], ['label' => 'فیلتر', 'key' => 'is_filterable', 'type' => 'bool']],
            'fields' => [
                ['name' => 'name', 'label' => 'نام ویژگی (مثلاً اندازه صفحه)', 'rules' => 'required|max:100'],
                ['name' => 'category_id', 'label' => 'دسته', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => ['' => '— همه دسته‌ها —'] + Category::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'type', 'label' => 'نوع', 'type' => 'select', 'rules' => 'required|in:text,number,select', 'options' => ['select' => 'انتخابی از لیست', 'text' => 'متن آزاد', 'number' => 'عدد']],
                ['name' => 'options_text', 'label' => 'گزینه‌ها (هر خط یک مقدار؛ مثلاً ۲۴ اینچ)', 'type' => 'textarea', 'virtual' => true, 'rows' => 6,
                    'value' => fn ($m) => $m->exists ? $m->options()->orderBy('sort_order')->pluck('value')->implode("\n") : ''],
                ['name' => 'sort_order', 'label' => 'ترتیب', 'type' => 'number', 'default' => 0],
                ['name' => 'is_filterable', 'label' => 'در فیلتر صفحه دسته نمایش داده شود', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }

    protected function saved(Model $m, Request $r, bool $isNew): void
    {
        $lines = collect(preg_split('/\R/u', (string) $r->input('options_text')))->map(fn ($v) => trim(strip_tags($v)))->filter()->unique()->values();
        $m->options()->whereNotIn('value', $lines)->delete();
        $have = $m->options()->pluck('value')->all();
        foreach ($lines as $i => $v) {
            if (! in_array($v, $have, true)) {
                AttributeOption::create(['attribute_id' => $m->id, 'value' => $v, 'sort_order' => $i]);
            } else {
                $m->options()->where('value', $v)->update(['sort_order' => $i]);
            }
        }
    }
}
