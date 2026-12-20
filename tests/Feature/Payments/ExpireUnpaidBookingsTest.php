<?php

namespace Tests\Feature\Payments;

use App\Actions\Bookings\CreateBooking;
use App\Actions\Bookings\ExpireUnpaidBookings;
use App\Enums\BookingStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use App\Models\Booking;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExpireUnpaidBookingsTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_expires_a_past_due_unpaid_hold_and_releases_its_slots(): void
    {
        $banquet = $this->makeBookableBanquet();
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => now()->addDays(10)->toDateString(),
            'time_slot' => TimeSlot::Day,
            'notes' => 'VIP guest',
        ], $banquet);
        $originalExpiry = $booking->expires_at->copy();

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(1, $count);

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $fresh->status);
        $this->assertTrue($fresh->expires_at->equalTo($originalExpiry));
        $this->assertNull($fresh->cancelled_at);
        $this->assertNull($fresh->confirmed_at);
        $this->assertSame('VIP guest', $fresh->notes);
        $this->assertSame(0, $fresh->slots()->count());

        $this->assertSame(0, app(ExpireUnpaidBookings::class)->handle());
    }

    #[Test]
    public function it_expires_a_past_due_hold_when_the_outstanding_attempt_is_still_pending_at_the_provider(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    #[Test]
    public function it_expires_a_past_due_hold_when_the_provider_lookup_is_unreachable(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        Http::fake(['*/epayment/lookup/*' => Http::failedConnection()]);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    #[Test]
    public function it_expires_a_past_due_hold_with_a_needs_review_flagged_attempt_without_calling_the_provider(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => [
                'outcome' => PaymentOutcome::NeedsReview->value,
                'reason' => 'amount_mismatch',
            ],
        ]);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(PaymentOutcome::NeedsReview->value, $payment->fresh()->response_payload['outcome']);
        Http::assertNothingSent();
    }

    #[Test]
    public function it_expires_a_past_due_hold_and_flags_review_when_a_completed_amount_mismatches(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['total_amount' => 100]);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(1, $count);

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $fresh->status);
        $this->assertNull($fresh->confirmed_at);
        $this->assertSame(0, $fresh->slots()->count());
        $this->assertStringContainsString("[payment:{$payment->id}:review]", (string) $fresh->notes);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame(PaymentOutcome::NeedsReview->value, $freshPayment->response_payload['outcome']);
    }

    #[Test]
    public function it_confirms_a_past_due_hold_when_reconciliation_verifies_a_completed_payment(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(0, $count);

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Confirmed, $fresh->status);
        $this->assertNotNull($fresh->confirmed_at);
        $this->assertNull($fresh->cancelled_at);
        $this->assertSame(1, $fresh->slots()->count());

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertNotNull($freshPayment->paid_at);
    }

    #[Test]
    public function it_leaves_unexpired_and_non_pending_holds_untouched(): void
    {
        $banquet = $this->makeBookableBanquet();

        $unexpired = $this->makePendingBooking([
            'expires_at' => now()->addMinutes(30),
            'event_date' => now()->addDays(11)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $noExpiry = $this->makePendingBooking([
            'expires_at' => null,
            'event_date' => now()->addDays(12)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $pendingApproval = $this->makeBooking($banquet, [
            'status' => BookingStatus::PendingApproval,
            'expires_at' => now()->subMinute(),
            'event_date' => now()->addDays(13)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ]);

        $confirmed = $this->makeBooking($banquet, [
            'status' => BookingStatus::Confirmed,
            'expires_at' => now()->subMinute(),
            'confirmed_at' => now()->subDay(),
            'event_date' => now()->addDays(14)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ]);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(0, $count);
        $this->assertSame(BookingStatus::PendingPayment, $unexpired->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $noExpiry->fresh()->status);
        $this->assertSame(BookingStatus::PendingApproval, $pendingApproval->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $confirmed->fresh()->status);
        $this->assertSame(1, $unexpired->slots()->count());
        $this->assertSame(1, $noExpiry->slots()->count());
        $this->assertSame(1, $pendingApproval->slots()->count());
        $this->assertSame(1, $confirmed->slots()->count());
    }

    #[Test]
    public function it_scopes_expiry_to_a_banquet_when_given(): void
    {
        $banquet = $this->makeBookableBanquet();
        $otherBanquet = $this->makeBookableBanquet();
        $date = now()->addDays(10)->toDateString();

        $target = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => $date,
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $untouched = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => $date,
            'time_slot' => TimeSlot::Day,
        ], $otherBanquet);

        $count = app(ExpireUnpaidBookings::class)->handle(banquet: $banquet);

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Expired, $target->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $untouched->fresh()->status);
    }

    #[Test]
    public function it_scopes_expiry_to_an_event_date_when_given(): void
    {
        $banquet = $this->makeBookableBanquet();
        $targetDate = now()->addDays(10)->toDateString();

        $target = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => $targetDate,
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $untouched = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => now()->addDays(11)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $count = app(ExpireUnpaidBookings::class)->handle(eventDate: $targetDate);

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Expired, $target->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $untouched->fresh()->status);
    }

    #[Test]
    public function it_scopes_expiry_to_a_single_booking_when_given(): void
    {
        $banquet = $this->makeBookableBanquet();

        $target = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => now()->addDays(10)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $untouched = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => now()->addDays(11)->toDateString(),
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $count = app(ExpireUnpaidBookings::class)->handle(booking: $target);

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Expired, $target->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $untouched->fresh()->status);
    }

    #[Test]
    public function the_bookings_expire_command_expires_past_due_holds_and_reports_the_count(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);

        $this->artisan('bookings:expire')
            ->expectsOutput('Expired 1 unpaid booking(s).')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());

        $this->artisan('bookings:expire')
            ->expectsOutput('Expired 0 unpaid booking(s).')
            ->assertSuccessful();
    }

    #[Test]
    public function a_released_hold_date_becomes_available_and_bookable_after_expiry(): void
    {
        $banquet = $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);
        $date = Carbon::parse(now()->addDays(10)->toDateString());

        $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'event_date' => $date->toDateString(),
            'time_slot' => TimeSlot::Day,
        ], $banquet);

        $count = app(ExpireUnpaidBookings::class)->handle();

        $this->assertSame(1, $count);
        $this->assertTrue(app(AvailabilityService::class)->isOptionAvailable($banquet, $date, SlotOption::Day));

        $booking = app(CreateBooking::class)->handle($banquet, $package, [
            'event_date' => $date->toDateString(),
            'slot' => SlotOption::Day->value,
            'guest_count' => 100,
            'customer_name' => 'New Guest',
            'customer_phone' => '9801234567',
            'customer_email' => null,
        ]);

        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertNotNull($booking->expires_at);
        $this->assertSame(1, $booking->slots()->count());
        $this->assertSame(2, Booking::count());
    }
}
