<?php

namespace App\Http\Controllers\Admin;

use App\Models\ShippingMethod;

class ShippingMethodController extends CrudController
{
    protected string $perm = 'settings.manage';

    protected function cfg(): array
    {
        return [
            'model' => ShippingMethod::class, 'route' => 'admin.shipping', 'title' => 'روش‌های ارسال (پس‌کرایه)', 'single' => 'روش ارسال', 'order' => ['sort_order', 'asc'],
            'columns' => [['label' => 'عنوان', 'key' => 'title'], ['label' => 'کد', 'key' => 'code'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool']],
            'fields' => [
                ['name' => 'title', 'label' => 'عنوان (مثلاً تیپاکس)', 'rules' => 'required|max:100'],
                ['name' => 'code', 'label' => 'کد لاتین یکتا', 'dir' => 'ltr', 'rules' => 'required|alpha_dash|max:40|unique:shipping_methods,code,{id}'],
                ['name' => 'description', 'label' => 'توضیح برای مشتری', 'type' => 'textarea', 'rows' => 3],
                ['name' => 'sort_order', 'label' => 'ترتیب', 'type' => 'number', 'default' => 0],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }

    protected function deleting($m): ?string
    {
        return \App\Models\Order::where('shipping_method_id', $m->id)->exists() ? 'روی سفارش‌ها استفاده شده؛ آن را غیرفعال کنید.' : null;
    }
}
