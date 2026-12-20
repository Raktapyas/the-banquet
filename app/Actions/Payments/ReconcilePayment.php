<?php

namespace App\Actions\Payments;

use App\Enums\PaymentOutcome;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payments\PaymentGatewayManager;
use App\Payments\PaymentResult;
use App\Payments\PaymentVerification;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ReconcilePayment
{
    public function __construct(
        private readonly PaymentGatewayManager $manager,
        private readonly PersistPaymentOutcome $persist,
    ) {}

    public function handle(Payment $payment): PaymentResult
    {
        $payment->refresh();

        if (! in_array($payment->status, [PaymentStatus::Initiated, PaymentStatus::Pending], true)
            || $payment->isFlaggedForReview()) {
            return $this->persist->idempotent($payment);
        }

        try {
            $verification = $this->manager->for($payment->provider)->reconcile($payment);
        } catch (Throwable $exception) {
            Log::error('payment.reconcile_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => $payment->provider->value,
                'error' => $exception->getMessage(),
            ]);

            $verification = new PaymentVerification(PaymentOutcome::Pending, [], null, 'provider_unreachable');
        }

        return $this->persist->handle($payment, $verification);
    }
}
