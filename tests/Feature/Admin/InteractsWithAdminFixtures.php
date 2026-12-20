<?php

namespace Tests\Feature\Admin;

use App\Enums\BanquetStatus;
use App\Enums\BookingStatus;
use App\Enums\District;
use App\Enums\PackageType;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use App\Enums\UserRole;
use App\Models\Banquet;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Str;

trait InteractsWithAdminFixtures
{
    protected function makeSuperAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::SuperAdmin,
            'banquet_id' => null,
        ], $attributes));
    }

    protected function makeBanquetAdmin(Banquet $banquet, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::BanquetAdmin,
            'banquet_id' => $banquet->getKey(),
        ], $attributes));
    }

    protected function makeBanquet(array $attributes = []): Banquet
    {
        $name = $attributes['name'] ?? 'Test Banquet';

        return Banquet::query()->create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'area' => 'Naxal',
            'district' => District::Kathmandu,
            'capacity' => 300,
            'hall_charge' => 50000,
            'status' => BanquetStatus::Pending,
        ], $attributes));
    }

    protected function makePackage(Banquet $banquet, array $attributes = []): Package
    {
        $name = $attributes['name'] ?? 'Gold Package';

        return Package::query()->create(array_merge([
            'banquet_id' => $banquet->getKey(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'type' => PackageType::Wedding,
            'price_per_plate' => 1500,
            'includes_hall' => false,
            'features' => ['Hall included'],
            'is_active' => true,
            'sort_order' => 0,
        ], $attributes));
    }

    protected function makeBooking(Banquet $banquet, array $attributes = []): Booking
    {
        $booking = Booking::query()->create(array_merge([
            'booking_code' => 'TB-'.Str::upper(Str::random(8)),
            'banquet_id' => $banquet->getKey(),
            'package_name' => 'Gold Package',
            'customer_name' => 'Sita Rai',
            'customer_phone' => '9800000000',
            'customer_email' => 'sita@example.test',
            'event_date' => now()->addDays(10)->toDateString(),
            'time_slot' => TimeSlot::Evening,
            'guest_count' => 100,
            'package_rate' => 1500,
            'hall_charge' => 50000,
            'total_amount' => 200000,
            'status' => BookingStatus::PendingApproval,
        ], $attributes));

        if ($booking->status->holdsSlot()) {
            $slots = $booking->isFullDay()
                ? SlotOption::FullDay->slots()
                : [$booking->time_slot];

            foreach ($slots as $slot) {
                BookingSlot::query()->create([
                    'banquet_id' => $booking->banquet_id,
                    'booking_id' => $booking->getKey(),
                    'event_date' => $booking->event_date->toDateString(),
                    'time_slot' => $slot,
                ]);
            }
        }

        return $booking;
    }

    protected function makePayment(Banquet $banquet, Booking $booking, array $attributes = []): Payment
    {
        return Payment::query()->create(array_merge([
            'banquet_id' => $banquet->getKey(),
            'booking_id' => $booking->getKey(),
            'provider' => PaymentProvider::Esewa,
            'amount' => 50000,
            'currency' => 'NPR',
            'status' => PaymentStatus::Success,
            'transaction_uuid' => 'TXN-'.Str::upper(Str::random(10)),
            'paid_at' => now(),
        ], $attributes));
    }

    protected function makeBlockedDate(Banquet $banquet, array $attributes = []): BlockedDate
    {
        return BlockedDate::query()->create(array_merge([
            'banquet_id' => $banquet->getKey(),
            'date' => now()->addDays(5)->toDateString(),
            'time_slot' => null,
            'reason' => 'Maintenance',
        ], $attributes));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validBanquetPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Himalaya Hall',
            'slug' => 'himalaya-hall',
            'area' => 'Baneshwor',
            'district' => District::Kathmandu->value,
            'capacity' => 450,
            'price_range' => 'NPR 1,500–2,500 per plate',
            'hall_charge' => 75000,
            'phone' => null,
            'latitude' => null,
            'longitude' => null,
            'map_url' => null,
            'place_id' => null,
            'description' => 'A demo venue.',
            'amenities' => "Parking\nCatering",
            'cover_image' => null,
        ], $overrides);
    }
}
