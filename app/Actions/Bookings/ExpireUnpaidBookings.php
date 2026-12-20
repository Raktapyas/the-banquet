<?php

namespace App\Actions\Bookings;

use App\Actions\Payments\ReconcilePayment;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ExpireUnpaidBookings
{
    public function __construct(
        private readonly ReconcilePayment $reconcilePayment,
    ) {}

    /**
     * Reconcile outstanding attempts and expire past-due pending_payment holds.
     */
    public function handle(?Banquet $banquet = null, ?string $eventDate = null, ?Booking $booking = null): int
    {
        $candidateIds = Booking::query()
            ->where('status', BookingStatus::PendingPayment)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->when($banquet !== null, fn ($query) => $query->where('banquet_id', $banquet->getKey()))
            ->when($eventDate !== null, fn ($query) => $query->where('event_date', $eventDate))
            ->when($booking !== null, fn ($query) => $query->whereKey($booking->getKey()))
            ->orderBy('id')
            ->pluck('id');

        $expired = 0;

        foreach ($candidateIds as $id) {
            try {
                if ($this->expireCandidate((int) $id)) {
                    $expired++;
                }
            } catch (Throwable $exception) {
                Log::error('bookings.expire_failed', [
                    'booking_id' => $id,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return $expired;
    }

    /**
     * Reconcile outside a transaction, then expire under a row lock when still past due.
     */
    private function expireCandidate(int $id): bool
    {
        $fresh = Booking::query()->find($id);

        if ($fresh === null || $fresh->status !== BookingStatus::PendingPayment) {
            return false;
        }

        $attempts = $fresh->payments()
            ->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Pending])
            ->orderBy('id')
            ->get()
            ->filter(fn (Payment $payment): bool => $payment->isOutstanding())
            ->values();

        foreach ($attempts as $attempt) {
            $this->reconcilePayment->handle($attempt);

            $fresh->refresh();

            if ($fresh->status !== BookingStatus::PendingPayment) {
                break;
            }
        }

        return DB::transaction(function () use ($id): bool {
            $locked = Booking::query()->whereKey($id)->lockForUpdate()->first();

            if ($locked === null || $locked->status !== BookingStatus::PendingPayment) {
                return false;
            }

            if ($locked->expires_at === null || $locked->expires_at->gt(now())) {
                return false;
            }

            $locked->status = BookingStatus::Expired;
            $locked->save();
            $locked->slots()->delete();

            return true;
        }, 3);
    }
}
