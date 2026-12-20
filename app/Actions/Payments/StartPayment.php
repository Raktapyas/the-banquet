<?php

namespace App\Actions\Payments;

use App\Actions\Bookings\ExpireUnpaidBookings;
use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\PaymentGatewayManager;
use App\Payments\PaymentStart;
use App\Payments\PaymentStartResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class StartPayment
{
    public function __construct(
        private readonly PaymentGatewayManager $manager,
        private readonly ExpireUnpaidBookings $expireUnpaid,
    ) {}

    public function handle(Booking $booking, PaymentProvider $provider): PaymentStartResult
    {
        $booking->refresh();

        if ($booking->status === BookingStatus::PendingPayment && $booking->holdHasLapsed()) {
            try {
                $this->expireUnpaid->handle(null, null, $booking);
            } catch (Throwable $exception) {
                Log::error('payments.start_expire_failed', [
                    'booking_id' => $booking->getKey(),
                    'provider' => $provider->value,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return PaymentStartResult::refused('We could not check your booking hold right now. Please try again.');
            }

            $booking->refresh();

            if ($booking->status === BookingStatus::PendingPayment && $booking->holdHasLapsed()) {
                return PaymentStartResult::refused('This booking hold has expired. Please create a new booking to reserve the slot.');
            }
        }

        if (! $booking->isPayable()) {
            return PaymentStartResult::refused($this->notPayableMessage($booking->status));
        }

        if ($booking->hasNeedsReviewPayment()) {
            return PaymentStartResult::refused('A payment for this booking is already being reviewed. Please do not pay again; the venue will contact you.');
        }

        $gateway = $this->manager->for($provider);

        if (! $gateway->isConfigured()) {
            return PaymentStartResult::refused("Online payment with {$provider->label()} is currently unavailable. Please try again later.");
        }

        $payment = $this->createAttempt($booking, $provider);

        if ($payment === null) {
            return PaymentStartResult::refused('This booking is no longer awaiting payment. Please check the booking status.');
        }

        try {
            $start = $gateway->start($payment);
        } catch (Throwable $exception) {
            Log::error('payments.start_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => $provider->value,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            $start = PaymentStart::failed('initiate_failed');
        }

        if ($start->isFailed()) {
            return $this->recordFailure($payment, $provider, $start);
        }

        return $this->recordStart($payment, $start);
    }

    private function createAttempt(Booking $booking, PaymentProvider $provider): ?Payment
    {
        return DB::transaction(function () use ($booking, $provider): ?Payment {
            $locked = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->first();

            if ($locked === null
                || $locked->status !== BookingStatus::PendingPayment
                || $locked->holdHasLapsed()) {
                return null;
            }

            return Payment::query()->create([
                'banquet_id' => $locked->banquet_id,
                'booking_id' => $locked->getKey(),
                'provider' => $provider,
                'amount' => (string) $locked->total_amount,
                'currency' => 'NPR',
                'status' => PaymentStatus::Initiated,
                'transaction_uuid' => (string) Str::uuid(),
                'provider_pidx' => null,
                'provider_transaction_id' => null,
                'request_payload' => null,
                'response_payload' => null,
                'paid_at' => null,
            ]);
        }, 3);
    }

    private function recordFailure(Payment $payment, PaymentProvider $provider, PaymentStart $start): PaymentStartResult
    {
        $fresh = DB::transaction(function () use ($payment, $start): Payment {
            $fresh = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status === PaymentStatus::Initiated) {
                $fresh->status = PaymentStatus::Failed;
                $fresh->request_payload = $start->requestPayload ?: $fresh->request_payload;
                $fresh->response_payload = $start->responsePayload ?: $fresh->response_payload;
                $fresh->save();
            }

            return $fresh;
        }, 3);

        Log::warning('payments.start_failed', [
            'payment_id' => $fresh->getKey(),
            'provider' => $provider->value,
            'reason' => $start->failureReason,
        ]);

        return PaymentStartResult::failed(
            $fresh,
            "We could not start the online payment with {$provider->label()}. Please try again."
        );
    }

    private function recordStart(Payment $payment, PaymentStart $start): PaymentStartResult
    {
        $fresh = DB::transaction(function () use ($payment, $start): Payment {
            $fresh = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status === PaymentStatus::Initiated) {
                $fresh->request_payload = $start->requestPayload;
                $fresh->response_payload = $start->responsePayload ?: null;

                if ($start->pidx !== null && $start->pidx !== '') {
                    $fresh->provider_pidx = $start->pidx;
                }

                $fresh->save();
            }

            return $fresh;
        }, 3);

        return PaymentStartResult::ready($fresh, $start);
    }

    private function notPayableMessage(BookingStatus $status): string
    {
        return match ($status) {
            BookingStatus::Confirmed => 'This booking is already confirmed. No further payment is needed.',
            BookingStatus::Expired => 'This booking hold has expired. Please create a new booking to reserve the slot.',
            BookingStatus::PendingApproval => 'This booking is awaiting venue approval. Online payment is not available yet.',
            BookingStatus::Rejected, BookingStatus::Cancelled => 'This booking is no longer active. Please create a new booking.',
            default => 'This booking can no longer be paid online.',
        };
    }
}
