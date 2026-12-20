<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingStatusTransition;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class RejectBooking
{
    /**
     * @throws InvalidBookingStatusTransition
     */
    public function handle(Booking $booking): void
    {
        if (! $booking->status->canBeRejected()) {
            throw new InvalidBookingStatusTransition(
                "Booking {$booking->booking_code} cannot be rejected from its current status."
            );
        }

        DB::transaction(function () use ($booking): void {
            $booking->forceFill([
                'status' => BookingStatus::Rejected,
                'cancelled_at' => now(),
            ])->save();

            $booking->slots()->delete();
        });
    }
}
