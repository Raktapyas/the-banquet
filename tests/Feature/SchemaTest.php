<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PackageType;
use App\Enums\TimeSlot;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Package;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    #[Test]
    public function package_includes_hall_defaults_to_false(): void
    {
        $banquet = Banquet::query()->firstOrFail();

        $package = Package::query()->create([
            'banquet_id' => $banquet->getKey(),
            'name' => 'Test Package',
            'slug' => 'test-package',
            'type' => PackageType::Party,
            'price_per_plate' => 1000,
        ]);

        $this->assertFalse($package->fresh()->includes_hall);
    }

    #[Test]
    public function booking_slots_are_unique_per_banquet_date_and_slot(): void
    {
        $confirmed = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();

        $duplicate = Booking::query()->create([
            'booking_code' => 'TB-DUPLICATE-001',
            'banquet_id' => $confirmed->banquet_id,
            'package_id' => $confirmed->package_id,
            'package_name' => $confirmed->package_name,
            'customer_name' => 'Duplicate Attempt',
            'customer_phone' => '+977-9800000099',
            'customer_email' => 'duplicate@thebanquet.test',
            'event_date' => $confirmed->event_date,
            'time_slot' => $confirmed->time_slot,
            'guest_count' => 100,
            'package_rate' => $confirmed->package_rate,
            'hall_charge' => $confirmed->hall_charge,
            'total_amount' => $confirmed->total_amount,
            'status' => BookingStatus::PendingPayment,
        ]);

        $this->expectException(QueryException::class);

        BookingSlot::query()->create([
            'banquet_id' => $confirmed->banquet_id,
            'booking_id' => $duplicate->getKey(),
            'event_date' => $confirmed->event_date,
            'time_slot' => $confirmed->time_slot,
        ]);
    }

    #[Test]
    public function deleting_a_slot_reservation_frees_the_slot(): void
    {
        $confirmed = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();
        $slot = $confirmed->slots->first();

        $this->assertNotNull($slot);

        $slot->delete();

        $replacement = Booking::query()->create([
            'booking_code' => 'TB-REPLACEMENT-001',
            'banquet_id' => $confirmed->banquet_id,
            'package_id' => $confirmed->package_id,
            'package_name' => $confirmed->package_name,
            'customer_name' => 'Replacement Attempt',
            'customer_phone' => '+977-9800000098',
            'customer_email' => 'replacement@thebanquet.test',
            'event_date' => $confirmed->event_date,
            'time_slot' => $confirmed->time_slot,
            'guest_count' => 100,
            'package_rate' => $confirmed->package_rate,
            'hall_charge' => $confirmed->hall_charge,
            'total_amount' => $confirmed->total_amount,
            'status' => BookingStatus::PendingPayment,
        ]);

        $newSlot = BookingSlot::query()->create([
            'banquet_id' => $confirmed->banquet_id,
            'booking_id' => $replacement->getKey(),
            'event_date' => $confirmed->event_date,
            'time_slot' => $confirmed->time_slot,
        ]);

        $this->assertModelExists($newSlot);
    }

    #[Test]
    public function a_full_day_booking_can_hold_both_the_day_and_evening_slots(): void
    {
        $confirmed = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();

        $booking = Booking::query()->create([
            'booking_code' => 'TB-FULLDAY-001',
            'banquet_id' => $confirmed->banquet_id,
            'package_id' => $confirmed->package_id,
            'package_name' => $confirmed->package_name,
            'customer_name' => 'Full Day Guest',
            'customer_phone' => '+977-9800000097',
            'customer_email' => 'fullday@thebanquet.test',
            'event_date' => '2027-06-15',
            'time_slot' => null,
            'full_day' => true,
            'guest_count' => 150,
            'package_rate' => 1500,
            'hall_charge' => 50000,
            'total_amount' => 275000,
            'status' => BookingStatus::PendingApproval,
        ]);

        BookingSlot::query()->create([
            'banquet_id' => $booking->banquet_id,
            'booking_id' => $booking->getKey(),
            'event_date' => '2027-06-15',
            'time_slot' => TimeSlot::Day,
        ]);
        BookingSlot::query()->create([
            'banquet_id' => $booking->banquet_id,
            'booking_id' => $booking->getKey(),
            'event_date' => '2027-06-15',
            'time_slot' => TimeSlot::Evening,
        ]);

        $booking->refresh();

        $this->assertTrue($booking->isFullDay());
        $this->assertSame('Full day', $booking->slotLabel());
        $this->assertCount(2, $booking->slots);
    }

    #[Test]
    public function a_single_slot_booking_labels_its_slot(): void
    {
        $confirmed = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();

        $this->assertFalse($confirmed->isFullDay());
        $this->assertSame('Day', $confirmed->slotLabel());
    }

    #[Test]
    public function event_dates_are_stored_as_plain_dates_on_bookings_and_slots(): void
    {
        $confirmed = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();

        $this->assertSame('2027-02-14', DB::table('bookings')->where('id', $confirmed->getKey())->value('event_date'));
        $this->assertSame('2027-02-14', DB::table('booking_slots')->where('booking_id', $confirmed->getKey())->value('event_date'));
    }

    #[Test]
    public function database_rejects_any_district_outside_the_three_allowed_values(): void
    {
        $this->expectException(QueryException::class);

        DB::table('banquets')->insert([
            'name' => 'Pokhara Palace',
            'slug' => 'pokhara-palace',
            'district' => 'pokhara',
            'capacity' => 300,
            'hall_charge' => 0,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    #[Test]
    public function booking_time_slot_is_cast_to_the_time_slot_enum(): void
    {
        $booking = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();

        $this->assertSame(TimeSlot::Day, $booking->time_slot);
    }
}
