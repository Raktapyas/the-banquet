<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\TimeSlot;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentDisplayTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function pending_payment_with_an_active_hold_shows_the_payment_panel_and_masked_summary(): void
    {
        // Arrange
        $this->travelTo(Carbon::parse('2026-12-20 09:00:00'));
        $booking = $this->makePendingBooking([
            'customer_phone' => '9801234567',
            'customer_email' => 'sita@example.test',
        ]);
        $expiresAt = $booking->expires_at->format('M j, Y g:i A');

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'esewa']), false);
        $response->assertSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'khalti']), false);
        $response->assertSee('Pay NPR 290,000.00 with eSewa');
        $response->assertSee('Pay NPR 290,000.00 with Khalti');
        $response->assertSee('290,000.00');
        $response->assertSee('Hold expires at '.$expiresAt);
        $response->assertDontSee(route('bookings.check-payment', ['booking' => $booking->booking_code]), false);
        $response->assertSee('noindex', false);
        $response->assertSee('98******67');
        $response->assertSee('s***@example.test');
        $response->assertDontSee('9801234567');
        $response->assertDontSee('sita@example.test');
        Http::assertNothingSent();
    }

    #[Test]
    public function pending_payment_with_an_outstanding_attempt_offers_check_payment_status(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $this->makeAttempt($booking, PaymentProvider::Khalti);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee(route('bookings.check-payment', ['booking' => $booking->booking_code]), false);
        $response->assertSee('Check payment status');
        $response->assertSee('If you already paid, do not pay again.');
        Http::assertNothingSent();
    }

    #[Test]
    public function pending_payment_with_a_needs_review_attempt_shows_the_under_review_notice_and_suppresses_forms(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => ['outcome' => 'needs_review', 'reason' => 'amount_mismatch'],
        ]);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('Payment under review');
        $response->assertSee('We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.');
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'esewa']), false);
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'khalti']), false);
        $response->assertDontSee(route('bookings.check-payment', ['booking' => $booking->booking_code]), false);
        Http::assertNothingSent();
    }

    #[Test]
    public function an_unconfigured_gateway_shows_a_note_instead_of_a_pay_form(): void
    {
        // Arrange
        Config::set('services.khalti.secret_key', '');
        $booking = $this->makePendingBooking();

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'esewa']), false);
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'khalti']), false);
        $response->assertSee('Khalti payment is currently unavailable.');
        Http::assertNothingSent();
    }

    #[Test]
    public function when_no_gateway_is_configured_the_panel_asks_the_guest_to_contact_the_venue(): void
    {
        // Arrange
        Config::set('services.esewa.secret_key', '');
        Config::set('services.khalti.secret_key', '');
        $booking = $this->makePendingBooking();

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('eSewa payment is currently unavailable.');
        $response->assertSee('Khalti payment is currently unavailable.');
        $response->assertSee('Online payment is currently unavailable. Please contact the venue to arrange payment.');
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'esewa']), false);
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'khalti']), false);
        Http::assertNothingSent();
    }

    #[Test]
    public function a_past_due_pending_payment_shows_the_expired_hold_state_without_sweeping(): void
    {
        // Arrange
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $slotCount = $booking->slots()->count();

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('This hold expired and the slot was released. If you believe you paid, contact the venue.');
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'esewa']), false);
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'khalti']), false);
        $response->assertDontSee(route('bookings.check-payment', ['booking' => $booking->booking_code]), false);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame($slotCount, $booking->slots()->count());
        $this->assertGreaterThan(0, $slotCount);
        Http::assertNothingSent();
    }

    #[Test]
    public function a_confirmed_booking_shows_the_confirmed_block_without_payment_forms(): void
    {
        // Arrange
        $booking = $this->makePendingBooking([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
            'expires_at' => null,
        ]);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('Payment received — booking confirmed');
        $this->assertNoPaymentOrCheckForms($response, $booking);
    }

    #[Test]
    public function an_expired_booking_shows_the_rebook_link_and_no_payment_forms(): void
    {
        // Arrange
        $banquet = $this->makeBookableBanquet();
        $booking = $this->makePendingBooking([
            'status' => BookingStatus::Expired,
            'expires_at' => null,
        ], $banquet);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('This booking has expired and the slot was released. If you believe you paid, contact the venue.');
        $response->assertSee(route('bookings.create', $banquet), false);
        $this->assertNoPaymentOrCheckForms($response, $booking);
    }

    #[Test]
    public function a_pending_approval_booking_shows_venue_review_copy_without_payment_forms(): void
    {
        // Arrange
        $booking = $this->makePendingBooking([
            'status' => BookingStatus::PendingApproval,
            'expires_at' => null,
        ]);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('This booking is awaiting venue approval. The venue will contact you to confirm the date and slot.');
        $this->assertNoPaymentOrCheckForms($response, $booking);
    }

    #[Test]
    public function a_rejected_booking_shows_inactive_copy_without_payment_forms(): void
    {
        // Arrange
        $booking = $this->makePendingBooking([
            'status' => BookingStatus::Rejected,
            'expires_at' => null,
        ]);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('This booking is no longer active.');
        $this->assertNoPaymentOrCheckForms($response, $booking);
    }

    #[Test]
    public function a_cancelled_booking_shows_cancelled_copy_without_payment_forms(): void
    {
        // Arrange
        $booking = $this->makePendingBooking([
            'status' => BookingStatus::Cancelled,
            'expires_at' => null,
        ]);

        // Act
        $response = $this->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('This booking was cancelled.');
        $this->assertNoPaymentOrCheckForms($response, $booking);
    }

    #[Test]
    public function an_error_flash_is_rendered_as_an_accessible_alert(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();

        // Act
        $response = $this
            ->withSession(['error' => 'Warning copy here'])
            ->get(route('bookings.show', ['booking' => $booking->booking_code]));

        // Assert
        $response->assertOk();
        $response->assertSee('Warning copy here');
        $response->assertSee('role="alert"', false);
    }

    private function assertNoPaymentOrCheckForms(TestResponse $response, Booking $booking): void
    {
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'esewa']), false);
        $response->assertDontSee(route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => 'khalti']), false);
        $response->assertDontSee(route('bookings.check-payment', ['booking' => $booking->booking_code]), false);
        Http::assertNothingSent();
    }
}
