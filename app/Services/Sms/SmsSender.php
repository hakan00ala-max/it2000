<?php

namespace App\Services\Sms;

use App\Exceptions\OtpException;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends SMS through Kavenegar. The API key lives (encrypted) in Settings -> SMS, never in code.
 * Dev mode: the message is written to storage/logs/laravel.log instead of being sent. Turn it OFF before launch.
 */
class SmsSender
{
    public function sendOtp(string $mobile, string $code): void
    {
        $template = DB::table('message_templates')->where('code', 'otp')->where('is_active', true)->value('body')
            ?? 'کد ورود شما به it2000.ir: {code}';
        $text = str_replace('{code}', $code, $template);

        $dev = self::devMode();

        if ($dev) {
            Log::info("[DEV OTP] mobile=$mobile code=$code");
            $this->record($mobile, 'dev_logged', null);

            return;
        }

        $key = Setting::get('sms_api_key');
        if (Setting::get('sms_enabled') !== '1' || ! $key) {
            throw new OtpException('سرویس پیامک فعال نیست. لطفاً بعداً تلاش کنید.');
        }

        try {
            $res = Http::timeout(8)->asForm()->post("https://api.kavenegar.com/v1/{$key}/sms/send.json", array_filter([
                'receptor' => $mobile,
                'sender' => Setting::get('sms_sender'),
                'message' => $text,
            ]));
            $ok = $res->successful() && (int) data_get($res->json(), 'return.status') === 200;
            $this->record($mobile, $ok ? 'sent' : 'failed', $ok ? null : substr((string) $res->body(), 0, 500));
        } catch (\Throwable $e) {
            $ok = false;
            Log::warning('SMS send failed: '.preg_replace('#/v1/[^/]+/#', '/v1/***/', $e->getMessage()));
            $this->record($mobile, 'failed', 'exception');
        }

        if (! $ok) {
            throw new OtpException('ارسال پیامک ناموفق بود. چند لحظه بعد دوباره تلاش کنید.');
        }
    }

    /**
     * Dev mode writes codes to the log instead of sending them. On the live site it is ignored:
     * a login code in a log file lets whoever can read that file sign in as any customer.
     */
    public static function devMode(): bool
    {
        return ! app()->isProduction() && Setting::get('sms_dev_mode', '1') === '1';
    }

    /**
     * On the staging copy (new.it2000.ir) with SMS dev mode on, the login code is shown on the code page,
     * so colleagues can test without access to the host's log files. Never on the live site: devMode() is false there.
     */
    public static function showCodeOnPage(): bool
    {
        return app()->environment('staging') && self::devMode();
    }

    /** Generic SMS (order confirmations, tracking codes, tests). */
    public function sendText(string $mobile, string $text, ?string $templateCode = null): void
    {
        $dev = self::devMode();
        if ($dev) {
            Log::info("[DEV SMS] to=$mobile text=$text");
            DB::table('message_logs')->insert(['template_code' => $templateCode, 'channel' => 'sms', 'to' => $mobile, 'body' => $text, 'status' => 'dev_logged', 'created_at' => now()]);

            return;
        }
        $key = Setting::get('sms_api_key');
        if (Setting::get('sms_enabled') !== '1' || ! $key) {
            throw new \RuntimeException('سرویس پیامک فعال نیست.');
        }
        try {
            $res = Http::timeout(8)->asForm()->post("https://api.kavenegar.com/v1/{$key}/sms/send.json", array_filter(['receptor' => $mobile, 'sender' => Setting::get('sms_sender'), 'message' => $text]));
            $ok = $res->successful() && (int) data_get($res->json(), 'return.status') === 200;
        } catch (\Throwable $e) {
            $ok = false;
        }
        DB::table('message_logs')->insert(['template_code' => $templateCode, 'channel' => 'sms', 'to' => $mobile, 'body' => $text, 'status' => $ok ? 'sent' : 'failed', 'created_at' => now()]);
        if (! $ok) {
            throw new \RuntimeException('ارسال پیامک ناموفق بود.');
        }
    }

    /** The code itself is never stored in message_logs. */
    private function record(string $mobile, string $status, ?string $response): void
    {
        DB::table('message_logs')->insert([
            'template_code' => 'otp', 'channel' => 'sms', 'to' => $mobile,
            'body' => 'کد ورود: ****', 'status' => $status, 'provider_response' => $response, 'created_at' => now(),
        ]);
    }
}
