<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BannerController extends CrudController
{
    protected string $perm = 'banners.manage';

    protected function cfg(): array
    {
        return [
            'model' => Banner::class, 'route' => 'admin.banners', 'title' => 'بنرهای تبلیغاتی', 'single' => 'بنر', 'search' => ['text', 'occasion'],
            'columns' => [['label' => 'مناسبت', 'key' => 'occasion'], ['label' => 'متن', 'key' => 'text'], ['label' => 'نوع', 'key' => 'type', 'type' => 'map', 'map' => ['promo' => 'بالای صفحه', 'slider' => 'اسلایدر', 'side' => 'کناری']], ['label' => 'روشن', 'key' => 'is_active', 'type' => 'bool'], ['label' => 'پایان', 'key' => 'ends_at', 'type' => 'date']],
            'actions' => [['label' => 'روشن/خاموش', 'route' => 'admin.banners.toggle']],
            'fields' => [
                ['name' => 'occasion', 'label' => 'مناسبت (فقط برای شما؛ مثلاً بلک‌فرایدی)'],
                ['name' => 'type', 'label' => 'نوع بنر', 'type' => 'select', 'rules' => 'required|in:promo,slider,side', 'options' => ['promo' => 'نوار ویژه بالای صفحه اول', 'slider' => 'اسلایدر', 'side' => 'کناری']],
                ['name' => 'text', 'label' => 'متن بنر', 'rules' => 'nullable|max:250'],
                ['name' => 'button_text', 'label' => 'متن دکمه'],
                ['name' => 'button_url', 'label' => 'لینک دکمه', 'dir' => 'ltr', 'rules' => 'nullable|max:250|safe_link', 'help' => 'مثلاً /discounts'],
                ['name' => 'color_theme', 'label' => 'رنگ', 'type' => 'select', 'rules' => 'required|in:dark,blue,red,green,purple', 'options' => ['dark' => 'تیره', 'blue' => 'آبی', 'red' => 'قرمز', 'green' => 'سبز', 'purple' => 'بنفش']],
                ['name' => 'image', 'label' => 'تصویر (برای اسلایدر/کناری)', 'type' => 'image', 'dir' => 'banners'],
                ['name' => 'starts_at', 'label' => 'شروع (شمسی)', 'type' => 'datetime'],
                ['name' => 'ends_at', 'label' => 'پایان (شمسی)', 'type' => 'datetime'],
                ['name' => 'show_timer', 'label' => 'تایمر معکوس تا پایان نمایش داده شود', 'type' => 'checkbox'],
                ['name' => 'is_dismissible', 'label' => 'کاربر بتواند ببندد', 'type' => 'checkbox', 'default' => true],
                ['name' => 'is_active', 'label' => 'روشن (نمایش در سایت)', 'type' => 'checkbox'],
            ],
        ];
    }

    protected function saved(Model $m, Request $r, bool $isNew): void
    {
        $this->exclusive($m);
    }

    private function exclusive(Banner $m): void
    {
        if ($m->type === 'promo' && $m->is_active) {
            Banner::where('type', 'promo')->where('id', '!=', $m->id)->update(['is_active' => false]);
        }
    }

    public function toggle(int $id)
    {
        $b = Banner::findOrFail($id);
        $b->update(['is_active' => ! $b->is_active]);
        $this->exclusive($b);

        return back()->with('status', $b->is_active ? 'بنر روشن شد.' : 'بنر خاموش شد.');
    }
}
