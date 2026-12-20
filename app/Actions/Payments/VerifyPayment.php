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

final class VerifyPayment
{
    public function __construct(
        private readonly PaymentGatewayManager $manager,
        private readonly PersistPaymentOutcome $persist,
    ) {}

    /**
     * @param  array<string, mixed>  $callback
     */
    public function handle(Payment $payment, array $callback): PaymentResult
    {
        $payment->refresh();

        if ($payment->status === PaymentStatus::Success || $payment->isFlaggedForReview()) {
            return $this->persist->idempotent($payment);
        }

        try {
            $verification = $this->manager->for($payment->provider)->verify($payment, $callback);
        } catch (Throwable $exception) {
            Log::error('payment.verify_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => $payment->provider->value,
                'error' => $exception->getMessage(),
            ]);

            $verification = new PaymentVerification(PaymentOutcome::Pending, [], null, 'provider_unreachable');
        }

        return $this->persist->handle($payment, $verification);
    }
}
