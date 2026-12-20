<?php

namespace Tests\Feature;

use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Payments\InteractsWithPaymentFixtures;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    private function service(): AvailabilityService
    {
        return app(AvailabilityService::class);
    }

    #[Test]
    public function a_free_date_has_both_slots_available(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(5);

        $this->assertSame(
            ['day' => true, 'evening' => true, 'full_day' => true],
            $this->service()->forDate($banquet, $date),
        );
    }

    #[Test]
    public function a_reserved_day_slot_leaves_the_evening_available(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(5);
        $this->reserveSlots($banquet, $date, [TimeSlot::Day]);

        $this->assertSame(
            ['day' => false, 'evening' => true, 'full_day' => false],
            $this->service()->forDate($banquet, $date),
        );
        $this->assertTrue($this->service()->isOptionAvailable($banquet, $date, SlotOption::Evening));
        $this->assertFalse($this->service()->isOptionAvailable($banquet, $date, SlotOption::Day));
        $this->assertFalse($this->service()->isOptionAvailable($banquet, $date, SlotOption::FullDay));
    }

    #[Test]
    public function a_whole_day_block_makes_both_slots_unavailable(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(5);
        $this->blockDate($banquet, $date);

        $this->assertSame(
            ['day' => false, 'evening' => false, 'full_day' => false],
            $this->service()->forDate($banquet, $date),
        );
    }

    #[Test]
    public function a_single_slot_block_only_blocks_that_slot(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(6);
        $this->blockDate($banquet, $date, TimeSlot::Evening);

        $this->assertSame(
            ['day' => true, 'evening' => false, 'full_day' => false],
            $this->service()->forDate($banquet, $date),
        );
    }

    #[Test]
    public function full_day_is_unavailable_when_either_slot_is_taken(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(7);
        $this->reserveSlots($banquet, $date, [TimeSlot::Evening]);

        $this->assertFalse($this->service()->isOptionAvailable($banquet, $date, SlotOption::FullDay));
        $this->assertTrue($this->service()->isOptionAvailable($banquet, $date, SlotOption::Day));
    }

    #[Test]
    public function past_dates_are_never_available(): void
    {
        $banquet = $this->makeBookableBanquet();

        $this->assertSame(
            ['day' => false, 'evening' => false, 'full_day' => false],
            $this->service()->forDate($banquet, Carbon::yesterday()),
        );
    }

    #[Test]
    public function a_booking_at_another_venue_does_not_block_this_venue(): void
    {
        $banquet = $this->makeBookableBanquet();
        $otherBanquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(8);
        $this->reserveSlots($otherBanquet, $date, [TimeSlot::Day, TimeSlot::Evening]);

        $this->assertTrue($this->service()->isOptionAvailable($banquet, $date, SlotOption::FullDay));
    }

    #[Test]
    public function a_released_slot_no_longer_blocks_the_date(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(9);
        $booking = $this->reserveSlots($banquet, $date, [TimeSlot::Day]);
        $booking->slots()->delete();

        $this->assertTrue($this->service()->isOptionAvailable($banquet, $date, SlotOption::Day));
    }

    #[Test]
    public function a_past_due_pending_payment_hold_does_not_block_availability_before_a_sweep(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(5);
        $this->makePendingBooking([
            'event_date' => $date->toDateString(),
            'time_slot' => TimeSlot::Day,
            'expires_at' => now()->subMinute(),
        ], $banquet);

        $this->assertSame(
            ['day' => true, 'evening' => true, 'full_day' => true],
            $this->service()->forDate($banquet, $date),
        );
        $this->assertTrue($this->service()->isOptionAvailable($banquet, $date, SlotOption::Day));
    }

    #[Test]
    public function an_active_pending_payment_hold_blocks_availability(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(5);
        $this->makePendingBooking([
            'event_date' => $date->toDateString(),
            'time_slot' => TimeSlot::Day,
            'expires_at' => now()->addMinutes(30),
        ], $banquet);

        $this->assertSame(
            ['day' => false, 'evening' => true, 'full_day' => false],
            $this->service()->forDate($banquet, $date),
        );
        $this->assertFalse($this->service()->isOptionAvailable($banquet, $date, SlotOption::Day));
    }

    #[Test]
    public function a_pending_payment_hold_without_an_expiry_blocks_availability(): void
    {
        $banquet = $this->makeBookableBanquet();
        $date = Carbon::tomorrow()->addDays(5);
        $this->makePendingBooking([
            'event_date' => $date->toDateString(),
            'time_slot' => TimeSlot::Evening,
            'expires_at' => null,
        ], $banquet);

        $this->assertSame(
            ['day' => true, 'evening' => false, 'full_day' => false],
            $this->service()->forDate($banquet, $date),
        );
        $this->assertFalse($this->service()->isOptionAvailable($banquet, $date, SlotOption::Evening));
    }

    #[Test]
    public function the_calendar_marks_each_day_in_the_range(): void
    {
        $banquet = $this->makeBookableBanquet();
        $start = Carbon::tomorrow();
        $this->reserveSlots($banquet, $start->copy()->addDays(2), [TimeSlot::Day]);
        $this->blockDate($banquet, $start->copy()->addDays(4), TimeSlot::Evening);

        $calendar = $this->service()->calendar($banquet, $start, 5);

        $this->assertCount(5, $calendar);
        $this->assertSame(
            ['day' => true, 'evening' => true, 'full_day' => true],
            $calendar[$start->toDateString()],
        );
        $this->assertSame(
            ['day' => false, 'evening' => true, 'full_day' => false],
            $calendar[$start->copy()->addDays(2)->toDateString()],
        );
        $this->assertSame(
            ['day' => true, 'evening' => false, 'full_day' => false],
            $calendar[$start->copy()->addDays(4)->toDateString()],
        );
    }
}
