<?php

namespace App\Payments;

use App\Enums\PaymentProvider;
use App\Payments\Contracts\PaymentGateway;

final class PaymentGatewayManager
{
    public function for(PaymentProvider $provider): PaymentGateway
    {
        return match ($provider) {
            PaymentProvider::Esewa => app(EsewaGateway::class),
            PaymentProvider::Khalti => app(KhaltiGateway::class),
        };
    }
}
