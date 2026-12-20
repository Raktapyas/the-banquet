<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    #[Test]
    public function pending_and_confirmed_statuses_hold_the_slot(): void
    {
        $this->assertTrue(BookingStatus::PendingPayment->holdsSlot());
        $this->assertTrue(BookingStatus::PendingApproval->holdsSlot());
        $this->assertTrue(BookingStatus::Confirmed->holdsSlot());
    }

    #[Test]
    public function closed_statuses_do_not_hold_the_slot(): void
    {
        $this->assertFalse(BookingStatus::Rejected->holdsSlot());
        $this->assertFalse(BookingStatus::Cancelled->holdsSlot());
        $this->assertFalse(BookingStatus::Expired->holdsSlot());
    }

    #[Test]
    public function only_pending_statuses_can_be_approved_or_rejected(): void
    {
        $this->assertTrue(BookingStatus::PendingPayment->canBeApproved());
        $this->assertTrue(BookingStatus::PendingApproval->canBeApproved());
        $this->assertTrue(BookingStatus::PendingApproval->canBeRejected());
        $this->assertFalse(BookingStatus::Confirmed->canBeApproved());
        $this->assertFalse(BookingStatus::Cancelled->canBeRejected());
    }

    #[Test]
    public function confirmed_and_pending_statuses_can_be_cancelled(): void
    {
        $this->assertTrue(BookingStatus::PendingPayment->canBeCancelled());
        $this->assertTrue(BookingStatus::PendingApproval->canBeCancelled());
        $this->assertTrue(BookingStatus::Confirmed->canBeCancelled());
        $this->assertFalse(BookingStatus::Rejected->canBeCancelled());
        $this->assertFalse(BookingStatus::Expired->canBeCancelled());
    }

    #[Test]
    public function only_pending_payment_status_is_payable(): void
    {
        $this->assertTrue(BookingStatus::PendingPayment->isPayable());
        $this->assertFalse(BookingStatus::PendingApproval->isPayable());
        $this->assertFalse(BookingStatus::Confirmed->isPayable());
        $this->assertFalse(BookingStatus::Rejected->isPayable());
        $this->assertFalse(BookingStatus::Cancelled->isPayable());
        $this->assertFalse(BookingStatus::Expired->isPayable());
    }
}
