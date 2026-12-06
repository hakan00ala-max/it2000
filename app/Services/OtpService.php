<?php

namespace App\Services;

use App\Exceptions\OtpException;
use App\Models\Customer;
use App\Models\OtpCode;
use App\Services\Sms\SmsSender;
use App\Support\Mobile;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public function __construct(private SmsSender $sms)
    {
    }

    /** Creates and sends a code. Returns the plain code only so tests can use it; controllers must ignore it. */
    public function issue(string $mobileInput, ?string $ip = null): string
    {
        $mobile = Mobile::normalize($mobileInput) ?? throw new OtpException('شماره موبایل معتبر نیست. مثال: ۰۹۱۲۱۲۳۴۵۶۷');
        $cfg = config('it2000.otp');

        $last = OtpCode::where('mobile', $mobile)->where('purpose', 'login')->latest('id')->first();
        if ($last && $last->created_at->gt(now()->subSeconds($cfg['resend_seconds']))) {
            $wait = $cfg['resend_seconds'] - $last->created_at->diffInSeconds(now());
            throw new OtpException('لطفاً '.max(1, (int) $wait).' ثانیه دیگر دوباره درخواست کنید.');
        }
        if (OtpCode::where('mobile', $mobile)->where('created_at', '>', now()->subMinutes(30))->count() >= $cfg['max_per_mobile']) {
            throw new OtpException('تعداد درخواست‌ها زیاد بود. حدود ۳۰ دقیقه بعد دوباره تلاش کنید.');
        }
        if ($ip && OtpCode::where('ip', $ip)->where('created_at', '>', now()->subHour())->count() >= $cfg['max_per_ip']) {
            throw new OtpException('درخواست‌های زیاد از این شبکه. کمی بعد تلاش کنید.');
        }

        $code = str_pad((string) random_int(0, 10 ** $cfg['length'] - 1), $cfg['length'], '0', STR_PAD_LEFT);

        OtpCode::create([
            'mobile' => $mobile,
            'code_hash' => Hash::make($code),
            'purpose' => 'login',
            'expires_at' => now()->addSeconds($cfg['ttl_seconds']),
            'ip' => $ip,
            'created_at' => now(),
        ]);

        $this->sms->sendOtp($mobile, $code);

        return $code;
    }

    /** Checks the code; creates the customer on first login. */
    public function verify(string $mobileInput, string $codeInput): Customer
    {
        $mobile = Mobile::normalize($mobileInput) ?? throw new OtpException('شماره موبایل معتبر نیست.');
        $code = preg_replace('/\D+/', '', Mobile::digits($codeInput));

        $otp = OtpCode::where('mobile', $mobile)->where('purpose', 'login')->whereNull('used_at')->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast()) {
            throw new OtpException('کد منقضی شده است. کد جدید بگیرید.');
        }
        // Count the guess with one conditional UPDATE, so many parallel requests cannot all
        // read "attempts = 0" and get more than max_attempts guesses at the same code.
        $counted = OtpCode::whereKey($otp->id)->whereNull('used_at')
            ->where('attempts', '<', config('it2000.otp.max_attempts'))->increment('attempts');
        if (! $counted) {
            throw new OtpException('تعداد تلاش‌های اشتباه زیاد بود. کد جدید بگیرید.');
        }

        if (! Hash::check($code, $otp->code_hash)) {
            throw new OtpException('کد واردشده درست نیست.');
        }

        // a code signs in once, even if two requests carry it at the same moment
        if (! OtpCode::whereKey($otp->id)->whereNull('used_at')->update(['used_at' => now()])) {
            throw new OtpException('این کد قبلاً استفاده شده است. کد جدید بگیرید.');
        }

        $customer = Customer::withTrashed()->firstOrCreate(['mobile' => $mobile]);
        if ($customer->trashed() || $customer->status === 'suspended') {
            throw new OtpException('حساب شما فعال نیست. با پشتیبانی تماس بگیرید.');
        }
        $customer->forceFill([
            'mobile_verified_at' => $customer->mobile_verified_at ?? now(),
            'last_activity_at' => now(),
        ])->save();

        return $customer;
    }
}
