<?php

namespace App\Payments;

use App\Models\Payment;

final readonly class PaymentStartResult
{
    public function __construct(
        public ?Payment $payment = null,
        public ?PaymentStart $start = null,
        public ?string $message = null,
    ) {}

    public static function ready(Payment $payment, PaymentStart $start): self
    {
        return new self(
            payment: $payment,
            start: $start,
        );
    }

    public static function failed(?Payment $payment, string $message): self
    {
        return new self(
            payment: $payment,
            message: $message,
        );
    }

    public static function refused(string $message): self
    {
        return new self(
            message: $message,
        );
    }

    public function isReady(): bool
    {
        return $this->start !== null;
    }
}
