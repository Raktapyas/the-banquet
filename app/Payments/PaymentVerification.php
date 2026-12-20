<?php

namespace App\Payments;

use App\Enums\PaymentOutcome;

final readonly class PaymentVerification
{
    /**
     * @param  array<string, mixed>  $responsePayload
     */
    public function __construct(
        public PaymentOutcome $outcome,
        public array $responsePayload = [],
        public ?string $providerTransactionId = null,
        public ?string $reason = null,
    ) {}
}
