<?php

namespace App\Services\Payment\Gateways;

use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payment\GatewayDriver;
use App\Services\Payment\VerifyResult;
use Illuminate\Support\Str;

/** Fake bank for local development only: shows a page with "success", "fail" and "cancel" buttons. */
class TestGateway implements GatewayDriver
{
    public function amount(int $toman): int
    {
        return $toman * 10;
    }

    public function request(Payment $payment, PaymentGateway $gateway, string $callbackUrl): string
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('درگاه آزمایشی فقط روی کامپیوتر توسعه فعال است.');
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
        if (! app()->environment('local', 'testing')) {
            return new VerifyResult(false, null, null, 'env', 'درگاه آزمایشی در این محیط مجاز نیست.');
        }

        return match ($input['status'] ?? '') {
            'OK' => new VerifyResult(true, (string) random_int(100000000, 999999999), '6037********1234'),
            'CANCEL' => new VerifyResult(false, null, null, 'canceled', 'پرداخت توسط شما لغو شد.'),
            default => new VerifyResult(false, null, null, 'failed', 'پرداخت آزمایشی ناموفق شد.'),
        };
    }
}
