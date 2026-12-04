<?php

namespace App\Services\Payment\Gateways;

use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payment\GatewayDriver;
use App\Services\Payment\VerifyResult;

/** Placeholder for banks whose driver has not been written yet (Mellat, Saman). */
class UnsupportedGateway implements GatewayDriver
{
    public function amount(int $toman): int
    {
        return $toman * 10;
    }

    public function request(Payment $payment, PaymentGateway $gateway, string $callbackUrl): string
    {
        throw new \RuntimeException('درایور این درگاه هنوز نوشته نشده است. از زرین‌پال استفاده کنید.');
    }

    public function authorityFrom(array $input): ?string
    {
        return null;
    }

    public function verify(Payment $payment, PaymentGateway $gateway, array $input): VerifyResult
    {
        return new VerifyResult(false, null, null, 'unsupported', 'درایور درگاه موجود نیست.');
    }
}
