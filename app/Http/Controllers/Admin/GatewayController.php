<?php

namespace App\Http\Controllers\Admin;

use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GatewayController extends CrudController
{
    protected string $perm = 'gateways.manage';

    protected function cfg(): array
    {
        return [
            'model' => PaymentGateway::class, 'route' => 'admin.gateways', 'title' => 'درگاه‌های پرداخت', 'single' => 'درگاه', 'can_create' => false, 'can_delete' => false, 'order' => ['sort_order', 'asc'],
            'columns' => [['label' => 'درگاه', 'key' => 'title'], ['label' => 'فعال', 'key' => 'is_active', 'type' => 'bool'], ['label' => 'پیش‌فرض', 'key' => 'is_default', 'type' => 'bool']],
            'fields' => [
                ['name' => 'title', 'label' => 'درگاه', 'type' => 'readonly'],
                ['name' => 'merchant_id', 'label' => 'مرچنت‌کد (زرین‌پال) — خالی = بدون تغییر', 'virtual' => true, 'dir' => 'ltr', 'value' => fn ($m) => ''],
                ['name' => 'sandbox', 'label' => 'حالت آزمایشی (Sandbox) زرین‌پال', 'type' => 'checkbox', 'virtual' => true, 'value' => fn ($m) => ! empty($m->credentials['sandbox'])],
                ['name' => 'is_active', 'label' => 'فعال', 'type' => 'checkbox', 'help' => 'درگاه ملت و سامان در این نسخه هنوز پیاده‌سازی نشده‌اند؛ فقط زرین‌پال فعال شود.'],
                ['name' => 'is_default', 'label' => 'درگاه پیش‌فرض', 'type' => 'checkbox'],
            ],
        ];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        $cred = (array) ($m->credentials ?? []);
        if (filled($r->input('merchant_id'))) {
            $cred['merchant_id'] = trim(strip_tags((string) $r->input('merchant_id')));
        }
        $cred['sandbox'] = $r->boolean('sandbox') ? 1 : 0;
        $data['credentials'] = $cred;
        if (($data['is_active'] ?? false) && $m && $m->code === 'zarinpal' && empty($cred['merchant_id'])) {
            $data['is_active'] = false;
            session()->flash('error', 'بدون مرچنت‌کد نمی‌توان درگاه را فعال کرد.');
        }

        return $data;
    }

    protected function saved(Model $m, Request $r, bool $isNew): void
    {
        if ($m->is_default) {
            PaymentGateway::where('id', '!=', $m->id)->update(['is_default' => false]);
        }
    }
}
