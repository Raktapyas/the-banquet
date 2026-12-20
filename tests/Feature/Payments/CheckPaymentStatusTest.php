<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\TimeSlot;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CheckPaymentStatusTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    private const SUCCESS_CONFIRMED = 'Payment received. Your booking is confirmed.';

    private const SUCCESS_LATE = 'Payment received. This booking was no longer awaiting payment, so the venue will contact you about a refund or rebooking.';

    private const PENDING = 'We are waiting for payment confirmation from the provider. If you paid, do not pay again; check back shortly.';

    private const NEEDS_REVIEW = 'We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.';

    private const NO_ATTEMPT = 'No payment attempt is awaiting confirmation. You can start a new payment from your booking page.';

    private const NO_COMPLETED_PAYMENT = 'No completed payment was found for this booking. If you were charged, contact the venue.';

    private const IDEMPOTENT_CONFIRMED = 'This payment has already been received and your booking is confirmed.';

    private const IDEMPOTENT_LATE = 'This payment has already been received. The venue will contact you about a refund or rebooking.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_confirms_a_pending_booking_when_the_esewa_status_api_reports_a_matching_complete_payment(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $slotCount = $booking->slots()->count();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Confirmed, $freshBooking->status);
        $this->assertNotNull($freshBooking->confirmed_at);
        $this->assertSame($slotCount, $freshBooking->slots()->count());

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertSame('REF-1', $freshPayment->provider_transaction_id);
        $this->assertNotNull($freshPayment->paid_at);

        Http::assertSentCount(1);
    }

    #[Test]
    public function it_confirms_a_pending_booking_when_the_khalti_lookup_reports_a_matching_completed_payment(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->confirmed_at);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertSame('KHALTI-TXN-1', $freshPayment->provider_transaction_id);

        Http::assertSentCount(1);
    }

    #[Test]
    public function it_keeps_the_booking_pending_and_shows_the_waiting_notice_when_the_provider_reports_pending(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::PENDING);

        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->confirmed_at);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        Http::assertSentCount(1);
    }

    #[Test]
    public function it_flags_a_mismatched_completed_payment_for_review_once_and_never_rechecks_it(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['total_amount' => 1]);
        $marker = "[payment:{$payment->id}:review]";

        // Act
        $first = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $first->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $first->assertSessionHas('error', self::NEEDS_REVIEW);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame(PaymentOutcome::NeedsReview->value, $freshPayment->response_payload['outcome']);
        $this->assertSame('amount_mismatch', $freshPayment->response_payload['reason']);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        Http::assertSentCount(1);

        // Act (replay)
        $second = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $second->assertSessionHas('error', self::NEEDS_REVIEW);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_shows_the_no_attempt_notice_without_http_when_the_booking_has_no_payments(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NO_ATTEMPT);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertNull($freshBooking->notes);
        Http::assertNothingSent();
    }

    #[Test]
    public function it_shows_the_no_attempt_notice_without_http_when_the_only_attempt_already_failed(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $this->makeAttempt($booking, PaymentProvider::Khalti, ['status' => PaymentStatus::Failed]);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertSessionHas('error', self::NO_ATTEMPT);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function it_shows_the_review_notice_without_http_when_the_only_attempt_is_flagged_for_review(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => [
                'outcome' => PaymentOutcome::NeedsReview->value,
                'reason' => 'amount_mismatch',
            ],
        ]);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NEEDS_REVIEW);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function it_shows_the_waiting_notice_and_keeps_the_booking_pending_when_the_provider_is_unreachable(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        Http::fake(['*/api/epay/transaction/status*' => Http::failedConnection()]);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::PENDING);

        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_shows_the_no_completed_payment_notice_when_the_provider_reports_not_found(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'NOT_FOUND']);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertSessionHas('error', self::NO_COMPLETED_PAYMENT);

        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_records_a_late_verified_payment_on_an_expired_booking_once_and_keeps_the_booking_expired(): void
    {
        // Arrange
        $booking = $this->makePendingBooking(['time_slot' => TimeSlot::Day]);
        $booking->update(['status' => BookingStatus::Expired]);
        $booking->slots()->delete();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);
        $marker = "[payment:{$payment->id}:verified]";

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_LATE);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        $this->assertNull($freshBooking->confirmed_at);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        Http::assertSentCount(1);

        // Act (replay)
        $second = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $second->assertSessionHas('status', self::IDEMPOTENT_LATE);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_shows_the_already_confirmed_notice_without_http_for_a_confirmed_booking_with_a_successful_payment(): void
    {
        // Arrange
        $booking = $this->makePendingBooking();
        $booking->update(['status' => BookingStatus::Confirmed, 'confirmed_at' => now()]);
        $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Success,
            'paid_at' => now(),
        ]);

        // Act
        $response = $this->post($this->checkPaymentUrl($booking));

        // Assert
        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::IDEMPOTENT_CONFIRMED);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    private function checkPaymentUrl(Booking $booking): string
    {
        return route('bookings.check-payment', ['booking' => $booking->booking_code]);
    }
}
