<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\SlotOption;
use App\Exceptions\SlotUnavailableException;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Package;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateBooking
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PricingCalculator $pricing,
        private readonly ExpireUnpaidBookings $expireUnpaid,
    ) {}

    /**
     * Create a pending-payment booking and hold its slot(s) in one transaction.
     *
     * @param  array{event_date: CarbonInterface|string, slot: SlotOption|string, guest_count: int, customer_name: string, customer_phone: string, customer_email?: ?string}  $data
     *
     * @throws SlotUnavailableException
     */
    public function handle(Banquet $banquet, Package $package, array $data): Booking
    {
        $date = Carbon::parse($data['event_date'])->startOfDay();
        $option = $data['slot'] instanceof SlotOption
            ? $data['slot']
            : SlotOption::from((string) $data['slot']);

        $this->expireUnpaid->handle($banquet, $date->toDateString());

        try {
            return DB::transaction(function () use ($banquet, $package, $data, $date, $option): Booking {
                if (! $this->availability->isOptionAvailable($banquet, $date, $option)) {
                    throw new SlotUnavailableException;
                }

                $quote = $this->pricing->quote($banquet, $package, (int) $data['guest_count']);

                $booking = Booking::query()->create([
                    'booking_code' => $this->generateBookingCode(),
                    'banquet_id' => $banquet->getKey(),
                    'package_id' => $package->getKey(),
                    'package_name' => $package->name,
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'customer_email' => $data['customer_email'] ?? null,
                    'event_date' => $date->toDateString(),
                    'time_slot' => $option->isFullDay() ? null : $option->slots()[0],
                    'full_day' => $option->isFullDay(),
                    'guest_count' => (int) $data['guest_count'],
                    'package_rate' => $quote['package_rate'],
                    'hall_charge' => $quote['hall_charge'],
                    'total_amount' => $quote['total_amount'],
                    'status' => BookingStatus::PendingPayment,
                    'expires_at' => now()->addMinutes((int) config('booking.hold_minutes', 30)),
                ]);

                foreach ($option->slots() as $slot) {
                    BookingSlot::query()->create([
                        'banquet_id' => $banquet->getKey(),
                        'booking_id' => $booking->getKey(),
                        'event_date' => $date->toDateString(),
                        'time_slot' => $slot,
                    ]);
                }

                return $booking->load('slots');
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw new SlotUnavailableException(previous: $exception);
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'database is locked')) {
                throw new SlotUnavailableException(previous: $exception);
            }

            throw $exception;
        }
    }

    private function generateBookingCode(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = 'TB-'.Str::upper(Str::random(8));

            if (! Booking::query()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique booking code.');
    }
}
