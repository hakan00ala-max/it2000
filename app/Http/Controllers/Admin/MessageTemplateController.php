<?php

namespace App\Http\Controllers\Admin;

use App\Models\MessageTemplate;

class MessageTemplateController extends CrudController
{
    protected string $perm = 'settings.manage';

    protected function cfg(): array
    {
        return [
            'model' => MessageTemplate::class, 'route' => 'admin.templates', 'title' => 'متن پیامک‌ها', 'single' => 'متن پیامک', 'can_create' => false, 'can_delete' => false,
            'columns' => [['label' => 'کد', 'key' => 'code'], ['label' => 'متن', 'key' => 'body'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool']],
            'fields' => [
                ['name' => 'code', 'label' => 'کد', 'type' => 'readonly'],
                ['name' => 'body', 'label' => 'متن (متغیرها مثل {code} و {order_number} را تغییر ندهید)', 'type' => 'textarea', 'rules' => 'required|max:500'],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox'],
            ],
        ];
    }
}
