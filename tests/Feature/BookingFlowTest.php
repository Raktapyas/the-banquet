<?php

namespace Tests\Feature;

use App\Actions\Bookings\CreateBooking;
use App\Actions\Bookings\ExpireUnpaidBookings;
use App\Actions\Bookings\RejectBooking;
use App\Enums\BanquetStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use App\Exceptions\SlotUnavailableException;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Payments\InteractsWithPaymentFixtures;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_date' => Carbon::tomorrow()->addDays(10)->toDateString(),
            'slot' => SlotOption::Day->value,
            'guest_count' => 120,
            'customer_name' => 'Sita Sharma',
            'customer_phone' => '9801234567',
            'customer_email' => 'sita.sharma@example.test',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function postBooking(Banquet $banquet, array $overrides = []): TestResponse
    {
        return $this->post(route('bookings.store', $banquet), $this->payload($overrides));
    }

    #[Test]
    public function it_creates_a_pending_approval_booking_with_a_pricing_snapshot_and_slot(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00'));

        $banquet = $this->makeBookableBanquet(['hall_charge' => 50000]);
        $package = $this->makeBookingPackage($banquet, ['price_per_plate' => 2000, 'includes_hall' => false]);

        $booking = app(CreateBooking::class)->handle($banquet, $package, $this->payload());

        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertNotNull($booking->expires_at);
        $this->assertTrue($booking->expires_at->equalTo(now()->addMinutes(30)));
        $this->assertSame('Wedding Celebration', $booking->package_name);
        $this->assertSame('2000.00', $booking->package_rate);
        $this->assertSame('50000.00', $booking->hall_charge);
        $this->assertSame('290000.00', $booking->total_amount);
        $this->assertSame(TimeSlot::Day, $booking->time_slot);
        $this->assertFalse($booking->isFullDay());
        $this->assertMatchesRegularExpression('/^TB-[A-Z0-9]{8}$/', $booking->booking_code);

        $slot = $booking->slots()->firstOrFail();
        $this->assertSame($banquet->getKey(), $slot->banquet_id);
        $this->assertSame($booking->event_date->toDateString(), $slot->event_date->toDateString());
        $this->assertSame(TimeSlot::Day, $slot->time_slot);
    }

    #[Test]
    public function it_creates_two_slot_rows_and_nulls_time_slot_for_a_full_day_booking(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $booking = app(CreateBooking::class)->handle($banquet, $package, $this->payload([
            'slot' => SlotOption::FullDay->value,
        ]));

        $booking->refresh();

        $this->assertTrue($booking->isFullDay());
        $this->assertNull($booking->time_slot);
        $this->assertSame('Full day', $booking->slotLabel());
        $this->assertSame(
            [TimeSlot::Day->value, TimeSlot::Evening->value],
            $booking->slots->pluck('time_slot')->map(fn (TimeSlot $slot) => $slot->value)->all(),
        );
    }

    #[Test]
    public function it_throws_and_persists_nothing_when_the_slot_is_already_taken(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);
        $this->reserveSlots($banquet, $date, [TimeSlot::Day]);

        try {
            app(CreateBooking::class)->handle($banquet, $package, $this->payload([
                'event_date' => $date->toDateString(),
            ]));
            $this->fail('Expected SlotUnavailableException was not thrown.');
        } catch (SlotUnavailableException) {
            // expected
        }

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSlot::count());
    }

    #[Test]
    public function it_throws_and_persists_nothing_when_a_full_day_request_finds_one_slot_taken(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(11);
        $this->reserveSlots($banquet, $date, [TimeSlot::Evening]);

        try {
            app(CreateBooking::class)->handle($banquet, $package, $this->payload([
                'event_date' => $date->toDateString(),
                'slot' => SlotOption::FullDay->value,
            ]));
            $this->fail('Expected SlotUnavailableException was not thrown.');
        } catch (SlotUnavailableException) {
            // expected
        }

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSlot::count());
    }

    #[Test]
    public function it_maps_a_unique_constraint_race_to_slot_unavailable_and_rolls_back_the_booking(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(12);

        // Simulate a lost race: availability reports free, but the slot is already held
        // by the time the action writes its ledger rows.
        $this->reserveSlots($banquet, $date, [TimeSlot::Day]);
        $optimisticAvailability = new class extends AvailabilityService
        {
            public function isOptionAvailable(Banquet $banquet, CarbonInterface $date, SlotOption $option): bool
            {
                return true;
            }
        };

        $action = new CreateBooking($optimisticAvailability, new PricingCalculator, app(ExpireUnpaidBookings::class));

        try {
            $action->handle($banquet, $package, $this->payload([
                'event_date' => $date->toDateString(),
            ]));
            $this->fail('Expected SlotUnavailableException was not thrown.');
        } catch (SlotUnavailableException) {
            // expected
        }

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSlot::count());
        $this->assertSame(0, Booking::query()->where('customer_name', 'Sita Sharma')->count());
    }

    #[Test]
    public function the_venue_detail_page_shows_availability_and_a_book_cta(): void
    {
        $banquet = $this->makeBookableBanquet();
        $tomorrow = Carbon::tomorrow();

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('Availability');
        $response->assertSee('Check availability & book');
        $response->assertSee($tomorrow->toDateString());

        $calendar = $response->viewData('calendar');
        $this->assertCount(14, $calendar);
        $this->assertArrayHasKey($tomorrow->toDateString(), $calendar);
    }

    #[Test]
    public function the_booking_page_renders_for_guests_and_reflects_availability(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(3);
        $this->reserveSlots($banquet, $date, [TimeSlot::Day]);

        $response = $this->get(route('bookings.create', [
            'banquet' => $banquet,
            'date' => $date->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee($banquet->name);
        $response->assertSee($package->name);

        $availability = $response->viewData('availability');
        $this->assertFalse($availability['day']);
        $this->assertTrue($availability['evening']);
        $this->assertFalse($availability['full_day']);
    }

    #[Test]
    public function the_booking_page_returns_not_found_for_an_unapproved_venue(): void
    {
        $banquet = $this->makeBookableBanquet(['status' => BanquetStatus::Pending]);

        $this->get(route('bookings.create', $banquet))->assertNotFound();
    }

    #[Test]
    public function submitting_a_booking_for_an_unapproved_venue_returns_not_found(): void
    {
        $banquet = $this->makeBookableBanquet(['status' => BanquetStatus::Pending]);
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, ['package_id' => $package->getKey()])->assertNotFound();
        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function a_guest_creates_a_day_booking_and_is_redirected_to_the_confirmation_page(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00'));

        $banquet = $this->makeBookableBanquet(['capacity' => 300, 'hall_charge' => 50000]);
        $package = $this->makeBookingPackage($banquet, ['price_per_plate' => 2000, 'includes_hall' => false]);

        $response = $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'guest_count' => 120,
        ]);

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', 'Your slot is held for 30 minutes. Complete payment to confirm your booking.');
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertNotNull($booking->expires_at);
        $this->assertTrue($booking->expires_at->equalTo(now()->addMinutes(30)));
        $this->assertSame('Wedding Celebration', $booking->package_name);
        $this->assertSame('2000.00', $booking->package_rate);
        $this->assertSame('50000.00', $booking->hall_charge);
        $this->assertSame('290000.00', $booking->total_amount);
        $this->assertSame(TimeSlot::Day, $booking->time_slot);
        $this->assertFalse($booking->isFullDay());
        $this->assertSame('Sita Sharma', $booking->customer_name);
        $this->assertSame('9801234567', $booking->customer_phone);
        $this->assertSame('sita.sharma@example.test', $booking->customer_email);
        $this->assertSame(1, $booking->slots()->count());
    }

    #[Test]
    public function an_evening_booking_reserves_only_the_evening_slot(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'slot' => SlotOption::Evening->value,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        $this->assertSame(TimeSlot::Evening, $booking->time_slot);
        $this->assertFalse($booking->isFullDay());
        $this->assertSame(1, $booking->slots()->count());
        $this->assertSame(TimeSlot::Evening, $booking->slots()->firstOrFail()->time_slot);
    }

    #[Test]
    public function a_guest_creates_a_full_day_booking_with_two_slot_rows(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'slot' => SlotOption::FullDay->value,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        $this->assertTrue($booking->isFullDay());
        $this->assertNull($booking->time_slot);
        $this->assertSame(2, $booking->slots()->count());
        $this->assertSame(
            [TimeSlot::Day->value, TimeSlot::Evening->value],
            $booking->slots->pluck('time_slot')->map(fn (TimeSlot $slot) => $slot->value)->all(),
        );
    }

    #[Test]
    public function a_past_due_unpaid_hold_is_released_when_a_new_booking_is_created_for_the_same_slot(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);

        $old = $this->makePendingBooking([
            'event_date' => $date->toDateString(),
            'time_slot' => TimeSlot::Day,
            'expires_at' => now()->subMinute(),
        ], $banquet);

        $response = $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Day->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $old->refresh();
        $this->assertSame(BookingStatus::Expired, $old->status);
        $this->assertSame(0, $old->slots()->count());

        $new = Booking::query()->whereKeyNot($old->getKey())->firstOrFail();
        $this->assertSame(BookingStatus::PendingPayment, $new->status);
        $this->assertSame(1, $new->slots()->count());
        $this->assertSame(TimeSlot::Day, $new->slots()->firstOrFail()->time_slot);
    }

    #[Test]
    public function a_past_due_hold_with_a_verified_payment_is_confirmed_and_blocks_a_new_booking(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);

        $old = $this->makePendingBooking([
            'event_date' => $date->toDateString(),
            'time_slot' => TimeSlot::Day,
            'expires_at' => now()->subMinute(),
        ], $banquet);
        $payment = $this->makeAttempt($old, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Day->value,
        ])->assertSessionHasErrors('slot');

        $old->refresh();
        $this->assertSame(BookingStatus::Confirmed, $old->status);
        $this->assertNotNull($old->confirmed_at);
        $this->assertSame(1, $old->slots()->count());
        $this->assertSame(1, Booking::count());
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
    }

    #[Test]
    public function an_includes_hall_package_waives_the_hall_charge(): void
    {
        $banquet = $this->makeBookableBanquet(['hall_charge' => 50000]);
        $package = $this->makeBookingPackage($banquet, [
            'price_per_plate' => 2500,
            'includes_hall' => true,
        ]);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'guest_count' => 100,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        $this->assertSame('0.00', $booking->hall_charge);
        $this->assertSame('250000.00', $booking->total_amount);
    }

    #[Test]
    public function the_confirmation_page_shows_the_summary_with_masked_contact_and_noindex(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(4);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::FullDay->value,
            'guest_count' => 120,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        $response->assertOk();
        $response->assertSee($booking->booking_code);
        $response->assertSee($banquet->name);
        $response->assertSee($date->format('M j, Y'));
        $response->assertSee('Full day');
        $response->assertSee('290,000.00');
        $response->assertSee('Sita Sharma');
        $response->assertSee('98******67');
        $response->assertDontSee('9801234567');
        $response->assertSee('s***@example.test');
        $response->assertDontSee('sita.sharma@example.test');
        $response->assertSee('noindex', false);
    }

    #[Test]
    public function the_confirmation_page_returns_not_found_for_an_unknown_booking_code(): void
    {
        $this->get(route('bookings.show', ['booking' => 'TB-NOPE1234']))->assertNotFound();
    }

    #[Test]
    public function it_rejects_a_past_event_date(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => Carbon::yesterday()->toDateString(),
        ])->assertSessionHasErrors('event_date');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_an_event_date_more_than_two_years_ahead(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => Carbon::today()->addYears(2)->addDay()->toDateString(),
        ])->assertSessionHasErrors('event_date');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_an_unknown_slot(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'slot' => 'midday',
        ])->assertSessionHasErrors('slot');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_guest_count_of_zero(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'guest_count' => 0,
        ])->assertSessionHasErrors('guest_count');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_guest_count_above_the_venue_capacity(): void
    {
        $banquet = $this->makeBookableBanquet(['capacity' => 300]);
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'guest_count' => 301,
        ])->assertSessionHasErrors('guest_count');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_an_inactive_package(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet, ['is_active' => false]);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
        ])->assertSessionHasErrors('package_id');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_package_that_belongs_to_another_venue(): void
    {
        $banquet = $this->makeBookableBanquet();
        $otherBanquet = $this->makeBookableBanquet();
        $foreignPackage = $this->makeBookingPackage($otherBanquet);

        $this->postBooking($banquet, [
            'package_id' => $foreignPackage->getKey(),
        ])->assertSessionHasErrors('package_id');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_an_invalid_email(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'customer_email' => 'not-an-email',
        ])->assertSessionHasErrors('customer_email');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_phone_number_with_too_few_digits(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'customer_phone' => '12345',
        ])->assertSessionHasErrors('customer_phone');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_missing_customer_name(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'customer_name' => '',
        ])->assertSessionHasErrors('customer_name');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_day_booking_when_the_day_slot_is_already_booked(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);
        $this->reserveSlots($banquet, $date, [TimeSlot::Day]);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Day->value,
        ])->assertSessionHasErrors('slot');

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSlot::count());
    }

    #[Test]
    public function it_rejects_a_full_day_booking_when_the_evening_slot_is_already_booked(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);
        $this->reserveSlots($banquet, $date, [TimeSlot::Evening]);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::FullDay->value,
        ])->assertSessionHasErrors('slot');

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSlot::count());
    }

    #[Test]
    public function it_rejects_a_booking_on_a_whole_day_blocked_date(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);
        $this->blockDate($banquet, $date);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Day->value,
        ])->assertSessionHasErrors('slot');

        $this->assertSame(0, Booking::count());
        $this->assertSame(0, BookingSlot::count());
    }

    #[Test]
    public function it_rejects_a_booking_on_a_blocked_single_slot(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);
        $this->blockDate($banquet, $date, TimeSlot::Evening);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Evening->value,
        ])->assertSessionHasErrors('slot');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function it_rejects_a_full_day_booking_when_one_slot_is_blocked(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);
        $this->blockDate($banquet, $date, TimeSlot::Day);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::FullDay->value,
        ])->assertSessionHasErrors('slot');

        $this->assertSame(0, Booking::count());
    }

    #[Test]
    public function day_and_evening_can_be_booked_back_to_back_on_the_same_date(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::tomorrow()->addDays(10);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Day->value,
        ])->assertRedirect();

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Evening->value,
        ])->assertRedirect();

        $this->assertSame(2, Booking::count());
        $this->assertSame(2, BookingSlot::count());
    }

    #[Test]
    public function an_admin_can_approve_a_newly_created_booking(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $admin = $this->makeBanquetAdmin($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.bookings.approve', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
    }

    #[Test]
    public function rejecting_a_full_day_booking_releases_both_slot_rows(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        $this->postBooking($banquet, [
            'package_id' => $package->getKey(),
            'slot' => SlotOption::FullDay->value,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(2, BookingSlot::count());

        app(RejectBooking::class)->handle($booking);

        $booking->refresh();
        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertSame(0, BookingSlot::count());
    }
}
