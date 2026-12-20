<?php

namespace App\Actions\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ReconcileExpiredBookingPayments
{
    public function __construct(
        private readonly ReconcilePayment $reconcilePayment,
    ) {}

    /**
     * Reconcile outstanding attempts on bookings that expired within the lookback window.
     *
     * @return array{checked: int, updated: int}
     */
    public function handle(): array
    {
        $cutoff = now()->subHours((int) config('payments.reconcile_hours', 24));
        $checked = 0;
        $updated = 0;

        $payments = Payment::query()
            ->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Pending])
            ->whereHas('booking', function ($query) use ($cutoff): void {
                $query->where('status', BookingStatus::Expired)
                    ->where('updated_at', '>=', $cutoff);
            })
            ->orderBy('id')
            ->lazyById(100);

        foreach ($payments as $payment) {
            if ($payment->isFlaggedForReview()) {
                continue;
            }

            try {
                $result = $this->reconcilePayment->handle($payment);
            } catch (Throwable $exception) {
                Log::error('payments.reconcile_failed', [
                    'payment_id' => $payment->getKey(),
                    'booking_id' => $payment->booking_id,
                    'provider' => $payment->provider->value,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                continue;
            }

            $checked++;

            if (! $result->alreadyHandled) {
                $updated++;
            }
        }

        return ['checked' => $checked, 'updated' => $updated];
    }
}
