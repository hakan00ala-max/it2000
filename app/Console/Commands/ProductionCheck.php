<?php

namespace App\Console\Commands;

use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Models\StaffUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Read-only check of the live server's settings before (and after) launch.
 * Changes nothing. Exit code 1 when something must be fixed.
 *
 *   php artisan it2000:check-production
 *   php artisan it2000:check-production --skip-http   (no request to the site itself)
 */
class ProductionCheck extends Command
{
    protected $signature = 'it2000:check-production {--skip-http : Do not request APP_URL to test HTTPS and /.env}';

    protected $description = 'بررسی آمادگی سایت برای سرور واقعی (چیزی را تغییر نمی‌دهد)';

    private int $fails = 0;

    private int $warns = 0;

    public function handle(): int
    {
        $this->line('');
        $this->line('<options=bold>بررسی آمادگی it2000 برای سرور واقعی</>');
        $this->line('');

        $this->section('تنظیمات اصلی (.env)');
        $this->check(app()->isProduction(), 'APP_ENV=production', 'APP_ENV باید production باشد (الان: '.app()->environment().')');
        $this->check(! config('app.debug'), 'APP_DEBUG=false', 'APP_DEBUG باید false باشد؛ وگرنه رمزها در صفحه خطا دیده می‌شوند');
        $this->check(filled(config('app.key')), 'APP_KEY ساخته شده', 'APP_KEY خالی است: php artisan key:generate (فقط یک بار)');
        $url = (string) config('app.url');
        $this->check(str_starts_with($url, 'https://') && ! str_contains($url, 'localhost'), "APP_URL=$url", "APP_URL باید آدرس واقعی با https باشد (الان: $url)");
        $this->check((bool) config('session.secure'), 'کوکی فقط روی HTTPS (SESSION_SECURE_COOKIE=true)', 'SESSION_SECURE_COOKIE=true نیست');
        $this->check(config('session.http_only') !== false, 'کوکی از دسترس جاوااسکریپت دور است', 'SESSION_HTTP_ONLY نباید false باشد');
        $this->check((bool) config('it2000.staff.two_factor_required'), 'ورود دو مرحله‌ای کارکنان روشن است', 'STAFF_2FA_REQUIRED باید true باشد', fail: true);
        $this->check(config('logging.channels.single.level') !== 'debug', 'سطح لاگ مناسب است (LOG_LEVEL)', 'LOG_LEVEL=debug است؛ روی سرور warning بگذارید', fail: false);
        $this->check(! $this->envFileHas('ADMIN_PASSWORD'), 'رمز مدیر اول در .env نمانده', 'ADMIN_PASSWORD هنوز در .env است؛ بعد از ساخت مدیر پاکش کنید', fail: false);
        $this->check(app()->configurationIsCached(), 'تنظیمات کش شده (سریع‌تر)', 'php artisan config:cache اجرا نشده', fail: false);

        $this->section('دیتابیس');
        $dbOk = false;
        try {
            DB::connection()->getPdo();
            $dbOk = true;
        } catch (\Throwable $e) {
            $this->check(false, '', 'اتصال به دیتابیس برقرار نشد: '.$e->getMessage());
        }
        if ($dbOk) {
            $driver = DB::getDriverName();
            $this->check(true, "اتصال به دیتابیس ($driver) برقرار است", '');
            $this->check($driver !== 'sqlite', 'دیتابیس MySQL/MariaDB است', 'دیتابیس SQLite است؛ برای سایت واقعی MySQL پیشنهاد می‌شود', fail: false);
            $this->check(config('database.connections.'.config('database.default').'.username') !== 'root' || $driver === 'sqlite',
                'کاربر دیتابیس root نیست', 'با کاربر root به دیتابیس وصل شده‌اید؛ یک کاربر جدا بسازید', fail: false);
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                // MyISAM tables have no foreign keys/transactions (orders, stock) and cause error 1071
                $myisam = rescue(fn () => collect(DB::select(
                    "select table_name as t from information_schema.tables where table_schema = database() and engine = 'MyISAM'"
                ))->pluck('t'), collect(), false);
                $this->check($myisam->isEmpty(), 'همه جدول‌ها InnoDB هستند',
                    'این جدول‌ها MyISAM هستند و باید InnoDB شوند (راهنمای انتشار، بخش «اگر خراب شد»): '.$myisam->join(', '));
            }
            $this->appChecks();
        }

        $this->section('فایل‌ها و پوشه‌ها');
        $this->check(is_link(public_path('storage')) || is_dir(public_path('storage')), 'لینک عکس‌ها (public/storage) هست', 'php artisan storage:link اجرا نشده؛ عکس محصولات دیده نمی‌شوند');
        foreach ([storage_path(), storage_path('logs'), storage_path('framework/sessions'), base_path('bootstrap/cache')] as $dir) {
            $this->check(is_writable($dir), 'قابل نوشتن: '.str_replace(base_path().'/', '', $dir), 'PHP نمی‌تواند در این پوشه بنویسد: '.$dir);
        }

        if (! $this->option('skip-http') && str_starts_with($url, 'http')) {
            $this->section('بررسی از راه اینترنت');
            $this->httpChecks($url);
        }

        $this->line('');
        if ($this->fails) {
            $this->error("  $this->fails مورد باید درست شود، $this->warns هشدار. سایت هنوز آماده نیست.");

            return self::FAILURE;
        }
        $this->info($this->warns ? "  مشکل جدی نیست؛ $this->warns هشدار را هم بررسی کنید." : '  همه چیز آماده است.');

        return self::SUCCESS;
    }

    private function appChecks(): void
    {
        $this->section('پنل مدیریت');
        try {
            $this->check(StaffUser::where('status', 'active')->exists(), 'حداقل یک مدیر فعال هست', 'هیچ مدیری ساخته نشده: php artisan db:seed --class=AdminUserSeeder');

            $smsDev = Setting::get('sms_dev_mode', app()->isProduction() ? '0' : '1') === '1';
            $this->check(! $smsDev, 'پیامک واقعی فرستاده می‌شود (حالت آزمایشی خاموش)', 'حالت آزمایشی پیامک روشن است؛ کد ورود به مشتری نمی‌رسد');
            $this->check(Setting::get('sms_enabled') === '1' && filled(Setting::get('sms_api_key')),
                'پیامک کاوه‌نگار روشن است و کلید API وارد شده', 'پیامک روشن نیست یا کلید کاوه‌نگار وارد نشده؛ مشتری کد ورود نمی‌گیرد');

            $real = PaymentGateway::where('is_active', true)->where('code', '!=', 'test')->get();
            $this->check($real->isNotEmpty(), 'درگاه پرداخت واقعی فعال است: '.$real->pluck('title')->join('، '), 'هیچ درگاه پرداخت واقعی فعال نیست', fail: false);
            foreach ($real->where('code', 'zarinpal') as $g) {
                $this->check(filled($g->credentials['merchant_id'] ?? null), 'مرچنت‌کد زرین‌پال وارد شده', 'مرچنت‌کد زرین‌پال خالی است');
                $this->check(empty($g->credentials['sandbox']), 'زرین‌پال در حالت واقعی است', 'زرین‌پال در حالت Sandbox است؛ پول واقعی گرفته نمی‌شود');
            }
            $this->check(! config('it2000.payment.test_gateway'), 'PAYMENT_TEST_GATEWAY خاموش است',
                'PAYMENT_TEST_GATEWAY=true در .env است؛ این فقط برای نسخه آزمایشی است (روی سرور واقعی کار نمی‌کند، ولی پاکش کنید)', fail: false);
            $this->check(! PaymentGateway::where('code', 'test')->where('is_active', true)->exists(),
                'درگاه آزمایشی خاموش است', 'درگاه آزمایشی در دیتابیس روشن است (روی سرور به مشتری نشان داده نمی‌شود، ولی خاموشش کنید)', fail: false);
        } catch (\Throwable $e) {
            $this->check(false, '', 'جدول‌ها ساخته نشده‌اند؟ php artisan migrate --force  ('.$e->getMessage().')');
        }
    }

    private function httpChecks(string $url): void
    {
        $url = rtrim($url, '/');
        try {
            $home = Http::timeout(10)->withoutRedirecting()->get($url.'/');
            $this->check($home->successful(), "صفحه اصلی باز می‌شود ({$home->status()})", "صفحه اصلی کد {$home->status()} داد");
            $this->check(str_contains((string) $home->header('Strict-Transport-Security'), 'max-age'), 'هدر HSTS فرستاده می‌شود', 'هدر HSTS نیست (HTTPS یا APP_ENV را بررسی کنید)', fail: false);

            $env = Http::timeout(10)->withoutRedirecting()->get($url.'/.env');
            $leak = $env->successful() && str_contains($env->body(), 'APP_KEY');
            $this->check(! $leak, 'فایل .env از اینترنت قابل دانلود نیست', 'خطر! فایل .env از اینترنت دانلود می‌شود. ریشه سایت باید پوشه public باشد');

            if (str_starts_with($url, 'https://')) {
                $plain = Http::timeout(10)->withoutRedirecting()->get('http://'.substr($url, 8).'/');
                $this->check(in_array($plain->status(), [301, 302, 307, 308], true) && str_starts_with((string) $plain->header('Location'), 'https://'),
                    'آدرس http به https منتقل می‌شود', 'نسخه http سایت به https منتقل نمی‌شود', fail: false);
            }
        } catch (\Throwable $e) {
            $this->check(false, '', 'سایت از روی سرور در دسترس نبود: '.$e->getMessage(), fail: false);
        }
    }

    private function envFileHas(string $key): bool
    {
        $file = base_path('.env');
        if (! is_file($file)) {
            return false;
        }

        return (bool) preg_match('/^'.preg_quote($key, '/').'=\s*["\']?[^"\'\s#]+/m', (string) file_get_contents($file));
    }

    private function section(string $title): void
    {
        $this->line('');
        $this->line("■ <fg=cyan>$title</>");
    }

    private function check(bool $ok, string $good, string $bad, bool $fail = true): void
    {
        if ($ok) {
            $this->line("  ✔ <fg=green>$good</>");

            return;
        }
        if ($fail) {
            $this->fails++;
            $this->line("  <fg=red>✘ $bad</>");
        } else {
            $this->warns++;
            $this->line("  <fg=yellow>! $bad</>");
        }
    }
}
