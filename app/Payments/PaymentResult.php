<?php

namespace App\Payments;

use App\Enums\PaymentOutcome;
use App\Models\Payment;

final readonly class PaymentResult
{
    public function __construct(
        public Payment $payment,
        public PaymentOutcome $outcome,
        public GuestNotice $notice,
        public bool $confirmedBooking = false,
        public bool $alreadyHandled = false,
        public ?string $reason = null,
    ) {}
}
