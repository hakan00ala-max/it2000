<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Runs on the staging copy right after the live database was imported into it (scripts/staging-refresh.sh).
 * Makes the copy safe to test on: no live secrets, no real SMS / Telegram / bank, no real customer data.
 * Refuses to run anywhere but APP_ENV=staging.
 */
class StagingSanitize extends Command
{
    protected $signature = 'it2000:staging-sanitize {--force : بدون پرسیدن}';

    protected $description = 'پاک‌سازی دیتابیس نسخه آزمایشی بعد از کپی از سایت اصلی (فقط روی staging)';

    public function handle(): int
    {
        if (! app()->environment('staging')) {
            $this->error('این دستور فقط روی نسخه آزمایشی (APP_ENV=staging) اجرا می‌شود. الان: '.app()->environment());

            return self::FAILURE;
        }
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if (in_array($host, ['it2000.ir', 'www.it2000.ir'], true)) {
            $this->error('APP_URL آدرس سایت اصلی است؛ این دستور روی سایت اصلی اجرا نمی‌شود.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('اطلاعات مشتری‌ها و رمزهای همین دیتابیس پاک می‌شود. ادامه؟')) {
            return self::FAILURE;
        }

        $this->secrets();
        $this->customers();
        $this->logs();
        Cache::flush();

        $this->info('✔ نسخه آزمایشی پاک‌سازی شد: رمزها پاک، پیامک آزمایشی، تلگرام و درگاه واقعی خاموش، اطلاعات مشتری‌ها ساختگی.');

        return self::SUCCESS;
    }

    /** Live secrets are encrypted with the live APP_KEY and unreadable here: remove them and switch the services off. */
    private function secrets(): void
    {
        DB::table('settings')->where('is_encrypted', true)->update(['value' => null]);
        foreach (['sms_dev_mode' => '1', 'sms_enabled' => '0', 'telegram_enabled' => '0'] as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'group' => str_starts_with($key, 'sms') ? 'sms' : 'telegram', 'is_encrypted' => false, 'updated_at' => now()]);
        }
        DB::table('settings')->whereIn('key', ['telegram_chat_id', 'telegram_proxy_url'])->update(['value' => null]);

        DB::table('payment_gateways')->update(['credentials' => null, 'is_active' => false, 'is_default' => false]);
        DB::table('payment_gateways')->updateOrInsert(['code' => 'test'], ['title' => 'درگاه آزمایشی (بدون پول واقعی)', 'is_active' => true, 'is_default' => true, 'sort_order' => 0, 'updated_at' => now()]);

        // staff keep their password; two-step login is set up again (the old secret is unreadable here)
        DB::table('staff_users')->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'remember_token' => null, 'last_login_ip' => null]);
        DB::table('users')->delete();
        DB::table('password_reset_tokens')->delete();
    }

    /** Real names, mobiles, addresses and IPs are replaced, so the test site holds no customer's personal data. */
    private function customers(): void
    {
        DB::table('customers')->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $c) {
                DB::table('customers')->where('id', $c->id)->update([
                    'first_name' => 'مشتری', 'last_name' => (string) $c->id, 'email' => null, 'remember_token' => null,
                    'mobile' => '0999'.str_pad((string) $c->id, 7, '0', STR_PAD_LEFT),
                ]);
            }
        });
        DB::table('addresses')->update(['receiver_name' => 'گیرنده آزمایشی', 'receiver_mobile' => '09990000000',
            'address' => 'آدرس آزمایشی', 'postal_code' => null, 'lat' => null, 'lng' => null]);
        DB::table('orders')->update(['ship_receiver_name' => 'گیرنده آزمایشی', 'ship_receiver_mobile' => '09990000000',
            'ship_address' => 'آدرس آزمایشی', 'ship_postal_code' => null, 'ship_lat' => null, 'ship_lng' => null,
            'client_ip' => null, 'client_info' => null, 'customer_note' => null]);
        DB::table('shipments')->update(['courier_mobile' => null, 'pickup_receiver_name' => null]);
        DB::table('payments')->update(['card_pan_masked' => null]);
        DB::table('product_comments')->update(['ip' => null]);
        DB::table('contact_messages')->delete();
    }

    private function logs(): void
    {
        foreach (['sessions', 'cache_locks', 'otp_codes', 'message_logs', 'login_attempts', 'jobs', 'failed_jobs'] as $table) {
            DB::table($table)->delete();
        }
        DB::table('page_views')->update(['ip' => null]);
        DB::table('audit_logs')->update(['ip' => null, 'user_agent' => null]);
    }
}
