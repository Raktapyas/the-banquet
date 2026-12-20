<?php

namespace App\Actions\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\GuestNotice;
use App\Payments\PaymentResult;
use App\Payments\PaymentVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class PersistPaymentOutcome
{
    private const SUCCESS_CONFIRMED = 'Payment received. Your booking is confirmed.';

    private const SUCCESS_LATE = 'Payment received. This booking was no longer awaiting payment, so the venue will contact you about a refund or rebooking.';

    private const PENDING = 'We are waiting for payment confirmation from the provider. If you completed payment, do not pay again; check back shortly.';

    private const NEEDS_REVIEW = 'We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.';

    private const FAILED = 'Payment was not completed. No payment was confirmed; you can try again from your booking page.';

    private const REFUNDED = 'This payment was refunded. Contact the venue if you have questions.';

    private const INVALID = 'We could not verify the payment response. No changes were made to your booking; if you were charged, contact the venue.';

    private const IDEMPOTENT_CONFIRMED = 'This payment has already been received and your booking is confirmed.';

    private const IDEMPOTENT_FOLLOW_UP = 'This payment has already been received. The venue will contact you about a refund or rebooking.';

    private const IDEMPOTENT_FAILED = 'This payment was not completed. You can start a new payment from your booking page.';

    public function handle(Payment $payment, PaymentVerification $verification): PaymentResult
    {
        return DB::transaction(function () use ($payment, $verification): PaymentResult {
            $fresh = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $booking = Booking::query()->whereKey($fresh->booking_id)->lockForUpdate()->firstOrFail();
            $fresh->setRelation('booking', $booking);

            if ($fresh->status === PaymentStatus::Success) {
                return $this->resultForExisting($fresh, $booking);
            }

            if ($fresh->isFlaggedForReview()) {
                return $this->resultForExisting($fresh, $booking);
            }

            return match ($verification->outcome) {
                PaymentOutcome::Invalid => $this->applyInvalid($fresh, $verification),
                PaymentOutcome::Succeeded => $this->applySucceeded($fresh, $booking, $verification),
                PaymentOutcome::Pending => $this->applyStatus($fresh, $verification, PaymentStatus::Pending, GuestNotice::error(self::PENDING)),
                PaymentOutcome::NeedsReview => $this->applyNeedsReview($fresh, $booking, $verification),
                PaymentOutcome::Failed => $this->applyStatus($fresh, $verification, PaymentStatus::Failed, GuestNotice::error(self::FAILED)),
                PaymentOutcome::Refunded => $this->applyStatus($fresh, $verification, PaymentStatus::Refunded, GuestNotice::error(self::REFUNDED)),
            };
        }, 3);
    }

    public function idempotent(Payment $payment): PaymentResult
    {
        $fresh = $payment->fresh(['booking']) ?? $payment;
        $fresh->loadMissing('booking');

        return $this->resultForExisting($fresh, $fresh->booking);
    }

    private function resultForExisting(Payment $fresh, ?Booking $booking): PaymentResult
    {
        if ($fresh->status === PaymentStatus::Success) {
            $confirmed = $booking?->status === BookingStatus::Confirmed;

            return new PaymentResult(
                $fresh,
                PaymentOutcome::Succeeded,
                GuestNotice::success($confirmed ? self::IDEMPOTENT_CONFIRMED : self::IDEMPOTENT_FOLLOW_UP),
                confirmedBooking: false,
                alreadyHandled: true,
            );
        }

        if ($fresh->status === PaymentStatus::Pending && $fresh->isFlaggedForReview()) {
            $reason = $fresh->response_payload['reason'] ?? null;

            return new PaymentResult(
                $fresh,
                PaymentOutcome::NeedsReview,
                GuestNotice::error(self::NEEDS_REVIEW),
                confirmedBooking: false,
                alreadyHandled: true,
                reason: is_string($reason) ? $reason : null,
            );
        }

        if ($fresh->status === PaymentStatus::Failed) {
            return new PaymentResult(
                $fresh,
                PaymentOutcome::Failed,
                GuestNotice::error(self::IDEMPOTENT_FAILED),
                confirmedBooking: false,
                alreadyHandled: true,
            );
        }

        if ($fresh->status === PaymentStatus::Refunded) {
            return new PaymentResult(
                $fresh,
                PaymentOutcome::Refunded,
                GuestNotice::error(self::REFUNDED),
                confirmedBooking: false,
                alreadyHandled: true,
            );
        }

        return new PaymentResult(
            $fresh,
            PaymentOutcome::Pending,
            GuestNotice::error(self::PENDING),
            confirmedBooking: false,
            alreadyHandled: true,
        );
    }

    private function applyInvalid(Payment $fresh, PaymentVerification $verification): PaymentResult
    {
        Log::warning('payment.verification_invalid', [
            'payment_id' => $fresh->id,
            'provider' => $fresh->provider->value,
            'reason' => $verification->reason,
        ]);

        return new PaymentResult(
            $fresh,
            PaymentOutcome::Invalid,
            GuestNotice::error(self::INVALID),
            confirmedBooking: false,
            alreadyHandled: false,
            reason: $verification->reason,
        );
    }

    private function applySucceeded(Payment $fresh, Booking $booking, PaymentVerification $verification): PaymentResult
    {
        $fresh->status = PaymentStatus::Success;
        $fresh->paid_at = now();
        $fresh->provider_transaction_id = $verification->providerTransactionId ?: $fresh->provider_transaction_id;
        $fresh->response_payload = $verification->responsePayload;
        $fresh->save();

        if ($booking->status === BookingStatus::PendingPayment) {
            $booking->status = BookingStatus::Confirmed;
            $booking->confirmed_at = now();
            $booking->cancelled_at = null;
            $booking->save();

            return new PaymentResult(
                $fresh,
                PaymentOutcome::Succeeded,
                GuestNotice::success(self::SUCCESS_CONFIRMED),
                confirmedBooking: true,
            );
        }

        $booking->appendNoteOnce(
            "[payment:{$fresh->id}:verified]",
            "Verified {$fresh->provider->label()} payment #{$fresh->id} (NPR {$fresh->amount}) after the booking became {$booking->status->label()}; manual follow-up required (possible refund or rebooking)."
        );

        return new PaymentResult(
            $fresh,
            PaymentOutcome::Succeeded,
            GuestNotice::success(self::SUCCESS_LATE),
            confirmedBooking: false,
        );
    }

    private function applyNeedsReview(Payment $fresh, Booking $booking, PaymentVerification $verification): PaymentResult
    {
        $reason = $verification->reason;

        $fresh->status = PaymentStatus::Pending;
        $fresh->response_payload = array_merge($verification->responsePayload, [
            'outcome' => PaymentOutcome::NeedsReview->value,
            'reason' => $reason,
        ]);
        $fresh->save();

        $booking->appendNoteOnce(
            "[payment:{$fresh->id}:review]",
            'Provider reported completed for '.$fresh->provider->label()." payment #{$fresh->id} but consistency check \"".($reason ?? 'unknown').'" failed; booking not confirmed; manual review/refund decision required.'
        );

        return new PaymentResult(
            $fresh,
            PaymentOutcome::NeedsReview,
            GuestNotice::error(self::NEEDS_REVIEW),
            confirmedBooking: false,
            alreadyHandled: false,
            reason: $reason,
        );
    }

    private function applyStatus(Payment $fresh, PaymentVerification $verification, PaymentStatus $status, GuestNotice $notice): PaymentResult
    {
        $fresh->status = $status;
        $fresh->response_payload = $verification->responsePayload;
        $fresh->save();

        return new PaymentResult(
            $fresh,
            $verification->outcome,
            $notice,
            confirmedBooking: false,
            alreadyHandled: false,
            reason: $verification->reason,
        );
    }
}
