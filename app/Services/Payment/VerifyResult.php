<?php

namespace App\Services\Payment;

class VerifyResult
{
    public function __construct(
        public bool $ok,
        public ?string $refId = null,
        public ?string $card = null,
        public ?string $errorCode = null,
        public ?string $message = null,
    ) {
    }
}
