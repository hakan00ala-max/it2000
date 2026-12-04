<?php

namespace App\Services\Payment\Gateways;

use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payment\GatewayDriver;
use App\Services\Payment\VerifyResult;
use Illuminate\Support\Facades\Http;

/** ZarinPal v4 REST API. credentials: merchant_id, sandbox (0/1). Amounts are sent in Rial (Toman x 10). */
class ZarinpalGateway implements GatewayDriver
{
    private function base(PaymentGateway $g): string
    {
        return ! empty($g->credentials['sandbox']) ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    public function amount(int $toman): int
    {
        return $toman * 10;
    }

    public function request(Payment $payment, PaymentGateway $gateway, string $callbackUrl): string
    {
        $res = Http::timeout(15)->acceptJson()->asJson()->post($this->base($gateway).'/pg/v4/payment/request.json', [
            'merchant_id' => $gateway->credentials['merchant_id'] ?? '',
            'amount' => $payment->amount_sent_to_gateway,
            'callback_url' => $callbackUrl,
            'description' => 'سفارش '.$payment->order->order_number.' - IT2000',
            'metadata' => ['mobile' => $payment->order->ship_receiver_mobile],
        ]);

        $code = (int) data_get($res->json(), 'data.code');
        $authority = data_get($res->json(), 'data.authority');
        if ($code !== 100 || ! $authority) {
            $err = data_get($res->json(), 'errors.code') ?? $code;
            throw new \RuntimeException('اتصال به درگاه ناموفق بود (کد '.$err.').');
        }
        $payment->update(['authority' => $authority]);

        return $this->base($gateway).'/pg/StartPay/'.$authority;
    }

    public function authorityFrom(array $input): ?string
    {
        return $input['Authority'] ?? null;
    }

    public function verify(Payment $payment, PaymentGateway $gateway, array $input): VerifyResult
    {
        if (($input['Status'] ?? '') !== 'OK') {
            return new VerifyResult(false, null, null, 'canceled', 'پرداخت توسط مشتری لغو شد یا ناموفق بود.');
        }

        $res = Http::timeout(20)->acceptJson()->asJson()->post($this->base($gateway).'/pg/v4/payment/verify.json', [
            'merchant_id' => $gateway->credentials['merchant_id'] ?? '',
            'amount' => $payment->amount_sent_to_gateway,
            'authority' => $payment->authority,
        ]);

        $code = (int) data_get($res->json(), 'data.code');
        if ($code === 100 || $code === 101) {   // 101 = already verified
            return new VerifyResult(true, (string) data_get($res->json(), 'data.ref_id'), data_get($res->json(), 'data.card_pan'));
        }

        return new VerifyResult(false, null, null, (string) (data_get($res->json(), 'errors.code') ?? $code), 'تایید پرداخت توسط درگاه انجام نشد.');
    }
}
