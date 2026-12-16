<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\Sms\SmsSender;
use App\Support\Audit;
use App\Support\Enamad;
use App\Support\Mobile;
use App\Support\Telegram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends AdminBase
{
    protected string $perm = 'settings.manage';

    /** section => [text keys, checkbox keys, file keys, secret keys] */
    private const SECTIONS = [
        'general' => ['text' => ['store_name', 'company', 'phone', 'whatsapp', 'address_title', 'address', 'working_hours', 'map_google', 'map_neshan', 'map_balad', 'map_embed',
            'address2_title', 'address2', 'phone2', 'working_hours2', 'map2_google', 'map2_neshan', 'map2_balad', 'map2_embed'], 'check' => ['map_show', 'map2_show'], 'file' => [], 'secret' => []],
        'blog' => ['text' => ['blog_cta_title', 'blog_cta_text', 'blog_cta_button', 'blog_cta_link'], 'check' => ['blog_cta_enabled'], 'file' => [], 'secret' => []],
        'branding' => ['text' => [], 'check' => ['logo_in_header', 'logo_in_footer', 'logo_in_invoice'], 'file' => ['logo', 'logo_light', 'favicon'], 'secret' => []],
        'trust' => ['text' => [], 'check' => [], 'file' => [], 'secret' => []], // eNamad seal: handled in saveTrust()
        'tax' => ['text' => ['tax_percent'], 'check' => ['tax_enabled'], 'file' => [], 'secret' => []],
        'alerts' => ['text' => ['low_stock_default', 'unpaid_order_alert_minutes'], 'check' => [], 'file' => [], 'secret' => []],
        'sms' => ['text' => ['sms_sender'], 'check' => ['sms_enabled', 'sms_dev_mode'], 'file' => [], 'secret' => ['sms_api_key']],
        'telegram' => ['text' => ['telegram_chat_id', 'telegram_proxy_url'], 'check' => ['telegram_enabled', 'telegram_on_paid_order', 'telegram_on_new_comment', 'telegram_on_low_stock', 'telegram_on_failed_payment'], 'file' => [], 'secret' => ['telegram_bot_token']],
    ];

    public function index()
    {
        $v = [];
        foreach (self::SECTIONS as $sec) {
            foreach ($sec['text'] as $k) { $v[$k] = Setting::get($k); }
            foreach ($sec['check'] as $k) { $v[$k] = Setting::get($k); }
            foreach ($sec['file'] as $k) { $v[$k] = Setting::get($k); }
            foreach ($sec['secret'] as $k) { $v[$k] = Setting::get($k) ? '1' : ''; } // never sent back to the browser
        }

        $seal = Enamad::current();
        $v['enamad'] = $seal ? Enamad::snippet($seal['id'], $seal['code']) : '';
        $v['enamad_id'] = $seal['id'] ?? '';

        return view('admin.settings', ['v' => $v]);
    }

    public function save(Request $r, string $section)
    {
        $s = self::SECTIONS[$section] ?? abort(404);
        if ($section === 'trust') {
            return $this->saveTrust($r);
        }
        // staff often paste Google's whole <iframe ...> code: keep only its src
        foreach (['map_embed', 'map2_embed'] as $k) {
            if (preg_match('~<iframe[^>]*\ssrc=["\']([^"\']+)~i', (string) $r->input($k), $m)) {
                $r->merge([$k => html_entity_decode($m[1])]);
            }
        }
        $r->validate(['logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048', 'logo_light' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048', 'favicon' => 'nullable|file|mimes:png,ico,jpg,jpeg|max:512',
            'telegram_proxy_url' => 'nullable|url:http,https,socks5|max:250', 'tax_percent' => 'nullable|numeric|between:0,100', 'map_google' => 'nullable|url:http,https|max:500|safe_link', 'map_neshan' => 'nullable|url:http,https|max:500|safe_link', 'map_balad' => 'nullable|url:http,https|max:500|safe_link', 'map_embed' => 'nullable|string|max:1000',
            'map2_google' => 'nullable|url:http,https|max:500|safe_link', 'map2_neshan' => 'nullable|url:http,https|max:500|safe_link', 'map2_balad' => 'nullable|url:http,https|max:500|safe_link', 'map2_embed' => 'nullable|string|max:1000',
            'address_title' => 'nullable|string|max:60', 'address2_title' => 'nullable|string|max:60', 'address' => 'nullable|string|max:500', 'address2' => 'nullable|string|max:500', 'phone2' => 'nullable|string|max:40', 'working_hours2' => 'nullable|string|max:150',
            'whatsapp' => 'nullable|string|max:40', 'blog_cta_title' => 'nullable|string|max:150', 'blog_cta_text' => 'nullable|string|max:500', 'blog_cta_button' => 'nullable|string|max:60', 'blog_cta_link' => 'nullable|string|max:500|safe_link']);

        foreach ($s['text'] as $k) {
            Setting::put($k, strip_tags((string) $r->input($k)), $section);
        }
        foreach ($s['check'] as $k) {
            Setting::put($k, $r->boolean($k) ? '1' : '0', $section);
        }
        foreach ($s['file'] as $k) {
            if ($r->hasFile($k)) {
                if ($old = Setting::get($k)) {
                    Storage::disk('public')->delete($old);
                }
                Setting::put($k, $r->file($k)->store('branding', 'public'), $section);
            } elseif ($r->boolean($k.'_remove') && ($old = Setting::get($k))) {
                Storage::disk('public')->delete($old);
                Setting::put($k, '', $section);
            }
        }
        foreach ($s['secret'] as $k) {
            if (filled($r->input($k))) { // blank = keep the current secret
                Setting::put($k, trim((string) $r->input($k)), $section, true);
            }
        }
        Audit::log('settings.'.$section, $this->staffId());

        return redirect()->route('admin.settings')->with('status', 'تنظیمات ذخیره شد.');
    }

    /** eNamad seal: keep only the id and Code from the pasted snippet; blank removes the seal. */
    private function saveTrust(Request $r)
    {
        $r->validate(['enamad' => 'nullable|string|max:2000']);
        $raw = trim((string) $r->input('enamad'));
        $seal = Enamad::parse($raw);
        if ($raw !== '' && ! $seal) {
            return back()->withInput()->withErrors(['enamad' => 'کد اینماد معتبر نیست. کل کدی را که سایت اینماد داده (شروع با <a و شامل trustseal.enamad.ir) کپی کنید.']);
        }
        Setting::put('enamad_id', $seal['id'] ?? '', 'trust');
        Setting::put('enamad_code', $seal['code'] ?? '', 'trust');
        Audit::log('settings.trust', $this->staffId());

        return redirect()->route('admin.settings')->with('status', $seal ? 'نماد اینماد ذخیره شد و در پایین همه صفحه‌های سایت نشان داده می‌شود.' : 'نماد اینماد حذف شد.');
    }

    public function testSms(Request $r, SmsSender $sms)
    {
        $mobile = Mobile::normalize((string) $r->input('mobile'));
        if (! $mobile) {
            return back()->with('error', 'شماره موبایل معتبر نیست.');
        }
        try {
            $sms->sendText($mobile, 'پیامک آزمایشی IT2000', 'test');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', SmsSender::devMode() ? 'حالت آزمایشی روشن است؛ پیامک واقعی ارسال نشد و فقط در لاگ ثبت شد.' : 'پیامک آزمایشی ارسال شد.');
    }

    public function testTelegram()
    {
        $err = Telegram::test();

        return back()->with($err ? 'error' : 'status', $err ?: 'پیام آزمایشی به تلگرام ارسال شد.');
    }
}
