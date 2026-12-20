<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingStatusTransition;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class ApproveBooking
{
    /**
     * @throws InvalidBookingStatusTransition
     */
    public function handle(Booking $booking): void
    {
        if (! $booking->status->canBeApproved()) {
            throw new InvalidBookingStatusTransition(
                "Booking {$booking->booking_code} cannot be approved from its current status."
            );
        }

        DB::transaction(function () use ($booking): void {
            $booking->forceFill([
                'status' => BookingStatus::Confirmed,
                'confirmed_at' => now(),
                'cancelled_at' => null,
            ])->save();
        });
    }
}
