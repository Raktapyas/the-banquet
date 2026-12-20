<?php

namespace Tests\Feature;

use App\Enums\BanquetStatus;
use App\Enums\BookingStatus;
use App\Enums\District;
use App\Enums\PackageType;
use App\Enums\TimeSlot;
use App\Models\Banquet;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Package;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

trait BookingFixtures
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeBookableBanquet(array $attributes = []): Banquet
    {
        $name = $attributes['name'] ?? 'Himalaya Grand Hall';

        return Banquet::query()->create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'area' => 'Baneshwor',
            'district' => District::Kathmandu,
            'capacity' => 300,
            'hall_charge' => 50000,
            'status' => BanquetStatus::Approved,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeBookingPackage(Banquet $banquet, array $attributes = []): Package
    {
        $name = $attributes['name'] ?? 'Wedding Celebration';

        return Package::query()->create(array_merge([
            'banquet_id' => $banquet->getKey(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'type' => PackageType::Wedding,
            'price_per_plate' => 2000,
            'includes_hall' => false,
            'features' => ['Hall', 'Stage'],
            'is_active' => true,
            'sort_order' => 0,
        ], $attributes));
    }

    /**
     * Reserve slot(s) for a date via an active booking row plus ledger rows.
     *
     * @param  list<TimeSlot>  $slots
     */
    protected function reserveSlots(Banquet $banquet, CarbonInterface|string $date, array $slots): Booking
    {
        $dateString = Carbon::parse($date)->toDateString();

        $booking = Booking::query()->create([
            'booking_code' => 'TB-'.Str::upper(Str::random(8)),
            'banquet_id' => $banquet->getKey(),
            'package_name' => 'Reserved Package',
            'customer_name' => 'Existing Guest',
            'customer_phone' => '9800000000',
            'event_date' => $dateString,
            'time_slot' => count($slots) > 1 ? null : $slots[0],
            'full_day' => count($slots) > 1,
            'guest_count' => 100,
            'package_rate' => 2000,
            'hall_charge' => 0,
            'total_amount' => 200000,
            'status' => BookingStatus::PendingApproval,
        ]);

        foreach ($slots as $slot) {
            BookingSlot::query()->create([
                'banquet_id' => $banquet->getKey(),
                'booking_id' => $booking->getKey(),
                'event_date' => $dateString,
                'time_slot' => $slot,
            ]);
        }

        return $booking;
    }

    protected function blockDate(Banquet $banquet, CarbonInterface|string $date, ?TimeSlot $slot = null): BlockedDate
    {
        return BlockedDate::query()->create([
            'banquet_id' => $banquet->getKey(),
            'date' => Carbon::parse($date)->toDateString(),
            'time_slot' => $slot,
            'reason' => 'Blocked for maintenance',
        ]);
    }
}
