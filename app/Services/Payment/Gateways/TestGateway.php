<?php

namespace App\Services\Payment\Gateways;

use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payment\GatewayDriver;
use App\Services\Payment\VerifyResult;
use Illuminate\Support\Str;

/**
 * Fake bank: shows a page with "success", "fail" and "cancel" buttons. No money moves.
 * Allowed on a development machine, in tests, and on the staging copy (new.it2000.ir) only when
 * APP_ENV=staging and PAYMENT_TEST_GATEWAY=true. Never on the live site (APP_ENV=production).
 */
class TestGateway implements GatewayDriver
{
    public static function allowed(): bool
    {
        if (app()->environment('local', 'testing')) {
            return true;
        }

        return app()->environment('staging') && (bool) config('it2000.payment.test_gateway');
    }

    public function amount(int $toman): int
    {
        return $toman * 10;
    }

    public function request(Payment $payment, PaymentGateway $gateway, string $callbackUrl): string
    {
        if (! self::allowed()) {
            throw new \RuntimeException('درگاه آزمایشی فقط روی کامپیوتر توسعه و نسخه آزمایشی سایت فعال است.');
        }
        $authority = 'TEST'.Str::upper(Str::random(14));
        $payment->update(['authority' => $authority]);

        return route('payment.test', ['authority' => $authority]);
    }

    public function authorityFrom(array $input): ?string
    {
        return $input['authority'] ?? null;
    }

    public function verify(Payment $payment, PaymentGateway $gateway, array $input): VerifyResult
    {
        if (! self::allowed()) {
            return new VerifyResult(false, null, null, 'env', 'درگاه آزمایشی در این محیط مجاز نیست.');
        }

        return match ($input['status'] ?? '') {
            'OK' => new VerifyResult(true, (string) random_int(100000000, 999999999), '6037********1234'),
            'CANCEL' => new VerifyResult(false, null, null, 'canceled', 'پرداخت توسط شما لغو شد.'),
            default => new VerifyResult(false, null, null, 'failed', 'پرداخت آزمایشی ناموفق شد.'),
        };
    }
}
