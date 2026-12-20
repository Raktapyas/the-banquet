<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingStatusTransition;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class CancelBooking
{
    /**
     * @throws InvalidBookingStatusTransition
     */
    public function handle(Booking $booking, string $reason): void
    {
        if (! $booking->status->canBeCancelled()) {
            throw new InvalidBookingStatusTransition(
                "Booking {$booking->booking_code} cannot be cancelled from its current status."
            );
        }

        DB::transaction(function () use ($booking, $reason): void {
            $note = trim('Cancelled: '.$reason);
            $notes = trim(implode("\n\n", array_filter([$booking->notes, $note])));

            $booking->forceFill([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'notes' => $notes,
            ])->save();

            $booking->slots()->delete();
        });
    }
}
