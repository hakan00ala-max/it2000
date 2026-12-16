<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        // categories (home appliances and entertainment included)
        $cats = ['مانیتور' => 'monitor', 'کیبورد و ماوس' => 'keyboard-mouse', 'قطعات کامپیوتر' => 'pc-parts', 'لوازم جانبی' => 'accessories', 'لوازم خانگی' => 'home-appliances', 'سرگرمی' => 'entertainment'];
        $i = 0;
        foreach ($cats as $name => $slug) {
            Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => ++$i]);
        }

        // shipping methods: post-paid, editable in admin
        $ship = [
            ['tehran_courier', 'پیک داخل تهران', 'کرایه پس از تحویل به پیک پرداخت می‌شود.'],
            ['tipax', 'تی‌پاکس (خارج از تهران)', 'کرایه توسط تی‌پاکس تعیین و هنگام تحویل پرداخت می‌شود.'],
            ['pickup', 'تحویل حضوری', 'تحویل در فروشگاه، بدون هزینه.'],
        ];
        foreach ($ship as $n => [$code, $title, $desc]) {
            DB::table('shipping_methods')->updateOrInsert(['code' => $code], ['title' => $title, 'description' => $desc, 'is_active' => true, 'sort_order' => $n + 1, 'created_at' => now(), 'updated_at' => now()]);
        }

        // payment gateways (inactive until credentials are entered in the admin panel)
        foreach ([['behpardakht_mellat', 'به‌پرداخت ملت'], ['saman', 'سامان کیش'], ['zarinpal', 'زرین‌پال']] as $n => [$code, $title]) {
            DB::table('payment_gateways')->updateOrInsert(['code' => $code], ['title' => $title, 'is_active' => false, 'sort_order' => $n + 1, 'created_at' => now(), 'updated_at' => now()]);
        }

        // fake bank: development machine, tests and the staging copy with PAYMENT_TEST_GATEWAY=true (never in production)
        if (\App\Services\Payment\Gateways\TestGateway::allowed()) {
            DB::table('payment_gateways')->updateOrInsert(['code' => 'test'], ['title' => 'درگاه آزمایشی (بدون پول واقعی)', 'is_active' => true, 'is_default' => true, 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }

        // storefront menu (each item can be hidden from the admin panel)
        $menu = [['خانه', '/'], ['کالای دست دوم', '/used'], ['برندها', '/brands'], ['مجله', '/blog'], ['تماس با ما', '/contact']];
        foreach ($menu as $n => [$title, $url]) {
            MenuItem::updateOrCreate(['url' => $url, 'location' => 'header'], ['title' => $title, 'sort_order' => $n + 1, 'is_visible' => true]);
        }
        // footer "quick links" (managed in admin: منوهای سایت → محل نمایش: فوتر)
        $footer = [['تماس با ما', '/contact'], ['مجله', '/blog'], ['برندها', '/brands'], ['مجوزها و گواهینامه‌ها', '/licenses']];
        foreach ($footer as $n => [$title, $url]) {
            MenuItem::firstOrCreate(['url' => $url, 'location' => 'footer'], ['title' => $title, 'sort_order' => $n + 1, 'is_visible' => true]);
        }

        // settings
        $s = [
            ['store_name', 'IT2000', 'general'], ['company', 'تامین اندیشه میهن', 'general'], ['phone', '۰۲۱-۴۱۶۰۳', 'general'],
            ['address', 'تهران، خیابان ولیعصر، بالاتر از طالقانی، مجتمع نور تهران، طبقه اول اداری، واحد ۱۳۰۳', 'general'],
            ['map_google', '', 'contact'], ['map_neshan', '', 'contact'], ['map_balad', '', 'contact'], ['working_hours', '', 'contact'],
            ['logo', '', 'branding'], ['logo_light', '', 'branding'], ['favicon', '', 'branding'],
            ['logo_in_header', '1', 'branding'], ['logo_in_footer', '1', 'branding'], ['logo_in_invoice', '1', 'branding'],
            ['tax_enabled', '0', 'tax'], ['tax_percent', '9', 'tax'],
            ['low_stock_default', '3', 'alerts'], ['unpaid_order_alert_minutes', '60', 'alerts'],
            ['sms_enabled', '0', 'sms'], ['sms_dev_mode', app()->isProduction() ? '0' : '1', 'sms'], ['sms_sender', '', 'sms'],
            ['telegram_enabled', '0', 'telegram'], ['telegram_chat_id', '', 'telegram'], ['telegram_proxy_url', '', 'telegram'],
            ['telegram_on_paid_order', '1', 'telegram'], ['telegram_on_new_comment', '1', 'telegram'], ['telegram_on_low_stock', '0', 'telegram'], ['telegram_on_failed_payment', '0', 'telegram'],
        ];
        foreach ($s as [$k, $v, $g]) {
            Setting::put($k, $v, $g);
        }
        // secrets are stored encrypted and entered from the admin panel only
        Setting::put('sms_api_key', null, 'sms', true);
        Setting::put('telegram_bot_token', null, 'telegram', true);

        // SMS templates
        $tpl = [
            ['otp', 'کد ورود شما به it2000.ir: {code}'],
            ['payment_confirmed', 'سفارش {order_number} با مبلغ {amount} تومان ثبت و پرداخت شد. IT2000'],
            ['cart_reminder', 'سبد خرید شما در IT2000 منتظر شماست. برای تکمیل خرید وارد سایت شوید.'],
            ['order_shipped', 'سفارش {order_number} ارسال شد. کد رهگیری: {tracking_code}'],
        ];
        foreach ($tpl as [$code, $body]) {
            DB::table('message_templates')->updateOrInsert(['code' => $code], ['channel' => 'sms', 'body' => $body, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        // Black Friday promo banner, switched OFF by default
        Banner::updateOrCreate(['type' => 'promo', 'occasion' => 'بلک‌فرایدی'], [
            'text' => 'جشنواره بلک‌فرایدی IT2000: تا ۷۰٪ تخفیف روی منتخب محصولات',
            'button_text' => 'مشاهده تخفیف‌ها', 'button_url' => '/discounts', 'color_theme' => 'dark',
            'show_timer' => true, 'is_dismissible' => true, 'is_active' => false,
        ]);
    }
}
