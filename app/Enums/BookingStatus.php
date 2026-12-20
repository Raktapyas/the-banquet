<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BookingStatus: string
{
    use HasOptions;

    case PendingPayment = 'pending_payment';
    case PendingApproval = 'pending_approval';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending Payment',
            self::PendingApproval => 'Pending Approval',
            self::Confirmed => 'Confirmed',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }

    /**
     * Statuses that keep a slot reserved.
     */
    public function holdsSlot(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::PendingApproval,
            self::Confirmed,
        ], true);
    }

    public function canBeApproved(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::PendingApproval,
        ], true);
    }

    public function canBeRejected(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::PendingApproval,
        ], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::PendingApproval,
            self::Confirmed,
        ], true);
    }

    public function isPayable(): bool
    {
        return $this === self::PendingPayment;
    }
}
