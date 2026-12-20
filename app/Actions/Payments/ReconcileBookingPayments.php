<?php

namespace App\Actions\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\GuestNotice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ReconcileBookingPayments
{
    private const SUCCESS_CONFIRMED = 'Payment received. Your booking is confirmed.';

    private const SUCCESS_LATE = 'Payment received. This booking was no longer awaiting payment, so the venue will contact you about a refund or rebooking.';

    private const WAITING = 'We are waiting for payment confirmation from the provider. If you paid, do not pay again; check back shortly.';

    private const NEEDS_REVIEW = 'We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.';

    private const NO_COMPLETED_PAYMENT = 'No completed payment was found for this booking. If you were charged, contact the venue.';

    private const NO_ATTEMPT = 'No payment attempt is awaiting confirmation. You can start a new payment from your booking page.';

    private const IDEMPOTENT_CONFIRMED = 'This payment has already been received and your booking is confirmed.';

    private const IDEMPOTENT_LATE = 'This payment has already been received. The venue will contact you about a refund or rebooking.';

    public function __construct(private readonly ReconcilePayment $reconcilePayment) {}

    public function handle(Booking $booking): GuestNotice
    {
        $booking = $booking->fresh(['payments']) ?? $booking;
        $payments = $booking->payments;

        $outstanding = $payments
            ->filter(static fn (Payment $payment): bool => $payment->isOutstanding())
            ->sortBy('id')
            ->values();

        if ($outstanding->isEmpty()) {
            return $this->noticeWithoutOutstanding($booking, $payments);
        }

        foreach ($outstanding as $payment) {
            try {
                $this->reconcilePayment->handle($payment);
            } catch (Throwable $exception) {
                Log::error('payments.check_failed', [
                    'payment_id' => $payment->getKey(),
                    'booking_id' => $booking->getKey(),
                    'provider' => $payment->provider->value,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $booking = $booking->fresh(['payments']) ?? $booking;

        return $this->noticeAfterReconcile($booking, $booking->payments);
    }

    /**
     * @param  Collection<int, Payment>  $payments
     */
    private function noticeWithoutOutstanding(Booking $booking, Collection $payments): GuestNotice
    {
        $hasSuccess = $payments->contains(static fn (Payment $payment): bool => $payment->status === PaymentStatus::Success);

        if ($hasSuccess && $booking->status === BookingStatus::Confirmed) {
            return GuestNotice::success(self::IDEMPOTENT_CONFIRMED);
        }

        if ($hasSuccess) {
            return GuestNotice::success(self::IDEMPOTENT_LATE);
        }

        if ($payments->contains(static fn (Payment $payment): bool => $payment->isFlaggedForReview())) {
            return GuestNotice::error(self::NEEDS_REVIEW);
        }

        return GuestNotice::error(self::NO_ATTEMPT);
    }

    /**
     * @param  Collection<int, Payment>  $payments
     */
    private function noticeAfterReconcile(Booking $booking, Collection $payments): GuestNotice
    {
        $hasSuccess = $payments->contains(static fn (Payment $payment): bool => $payment->status === PaymentStatus::Success);

        if ($hasSuccess && $booking->status === BookingStatus::Confirmed) {
            return GuestNotice::success(self::SUCCESS_CONFIRMED);
        }

        if ($hasSuccess) {
            return GuestNotice::success(self::SUCCESS_LATE);
        }

        if ($payments->contains(static fn (Payment $payment): bool => $payment->isFlaggedForReview())) {
            return GuestNotice::error(self::NEEDS_REVIEW);
        }

        if ($payments->contains(static fn (Payment $payment): bool => $payment->isOutstanding())) {
            return GuestNotice::error(self::WAITING);
        }

        return GuestNotice::error(self::NO_COMPLETED_PAYMENT);
    }
}
