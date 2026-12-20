<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isBanquetAdmin();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($booking->banquet));
    }

    public function update(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function approve(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function reject(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }
}
