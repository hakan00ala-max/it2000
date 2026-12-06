<?php

namespace App\Http\Controllers\Admin;

use App\Models\MenuItem;

class MenuItemController extends CrudController
{
    protected string $perm = 'settings.manage';

    protected function cfg(): array
    {
        return [
            'model' => MenuItem::class, 'route' => 'admin.menu', 'title' => 'منوهای سایت (بالا و فوتر)', 'single' => 'آیتم منو', 'order' => ['sort_order', 'asc'],
            'columns' => [['label' => 'عنوان', 'key' => 'title'], ['label' => 'لینک', 'key' => 'url'], ['label' => 'محل نمایش', 'key' => 'location', 'type' => 'map', 'map' => MenuItem::LOCATIONS], ['label' => 'نمایش', 'key' => 'is_visible', 'type' => 'bool']],
            'fields' => [
                ['name' => 'title', 'label' => 'عنوان', 'rules' => 'required|max:60'],
                ['name' => 'url', 'label' => 'لینک (مثلاً /discounts)', 'dir' => 'ltr', 'rules' => 'required|max:250|safe_link'],
                ['name' => 'location', 'label' => 'محل نمایش', 'type' => 'select', 'options' => MenuItem::LOCATIONS, 'default' => 'header', 'rules' => 'required|in:header,footer'],
                ['name' => 'sort_order', 'label' => 'ترتیب', 'type' => 'number', 'default' => 0],
                ['name' => 'is_visible', 'label' => 'نمایش داده شود', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }
}
