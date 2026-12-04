<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\PaymentGateway;

interface GatewayDriver
{
    /** Contacts the bank, stores the authority/token on $payment and returns the URL the customer must be sent to. */
    public function request(Payment $payment, PaymentGateway $gateway, string $callbackUrl): string;

    /** Which query/body value identifies the payment in the bank's callback. */
    public function authorityFrom(array $input): ?string;

    /** Asks the bank to confirm the payment. Called on the server, never trusted from the browser. */
    public function verify(Payment $payment, PaymentGateway $gateway, array $input): VerifyResult;

    /** Amount in the unit the bank expects (our prices are Toman). */
    public function amount(int $toman): int;
}
