<?php

namespace App\Http\Controllers\Admin;

use App\Models\License;

class LicenseController extends CrudController
{
    protected string $perm = 'content.manage';

    protected function cfg(): array
    {
        return [
            'model' => License::class, 'route' => 'admin.licenses', 'title' => 'مجوزها و نمادها', 'single' => 'مجوز', 'search' => ['title'], 'order' => ['sort_order', 'asc'],
            'columns' => [['label' => 'عنوان', 'key' => 'title'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool']],
            'fields' => [
                ['name' => 'title', 'label' => 'عنوان (مثلاً اینماد)', 'rules' => 'required|max:150'],
                ['name' => 'description', 'label' => 'توضیحات', 'type' => 'textarea'],
                ['name' => 'image_path', 'label' => 'تصویر مجوز/نماد', 'type' => 'image', 'dir' => 'licenses'],
                ['name' => 'verification_url', 'label' => 'لینک استعلام', 'dir' => 'ltr', 'rules' => 'nullable|url:http,https|max:300|safe_link'],
                ['name' => 'sort_order', 'label' => 'ترتیب', 'type' => 'number', 'default' => 0],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }
}
