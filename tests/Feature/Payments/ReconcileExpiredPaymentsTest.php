<?php

namespace Tests\Feature\Payments;

use App\Actions\Payments\ReconcileExpiredBookingPayments;
use App\Enums\BookingStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\TimeSlot;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ReconcileExpiredPaymentsTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_reconciles_a_completed_khalti_attempt_on_a_recently_expired_booking_once(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);
        $marker = "[payment:{$payment->id}:verified]";

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 1, 'updated' => 1], $summary);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        $this->assertNull($freshBooking->confirmed_at);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertSame('KHALTI-TXN-1', $freshPayment->provider_transaction_id);
        $this->assertNotNull($freshPayment->paid_at);
        Http::assertSentCount(1);

        // Act (rerun)
        $second = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 0, 'updated' => 0], $second);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_reconciles_a_completed_esewa_attempt_on_a_recently_expired_booking(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment);
        $marker = "[payment:{$payment->id}:verified]";

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 1, 'updated' => 1], $summary);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertSame('REF-1', $freshPayment->provider_transaction_id);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_skips_attempts_on_expired_bookings_older_than_the_lookback_window(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        Booking::query()->whereKey($booking->getKey())->update(['updated_at' => now()->subHours(25)]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 0, 'updated' => 0], $summary);
        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::Initiated, $payment->fresh()->status);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
    }

    #[Test]
    public function it_respects_the_configured_reconcile_hours_lookback(): void
    {
        // Arrange
        Config::set('payments.reconcile_hours', 1);

        $oldBooking = $this->makeExpiredBooking(['event_date' => now()->addDays(10)->toDateString()]);
        Booking::query()->whereKey($oldBooking->getKey())->update(['updated_at' => now()->subHours(25)]);
        $oldPayment = $this->makeAttempt($oldBooking, PaymentProvider::Khalti);

        $recentBooking = $this->makeExpiredBooking(['event_date' => now()->addDays(11)->toDateString()]);
        Booking::query()->whereKey($recentBooking->getKey())->update(['updated_at' => now()->subMinutes(30)]);
        $recentPayment = $this->makeAttempt($recentBooking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($recentPayment);

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 1, 'updated' => 1], $summary);
        Http::assertSentCount(1);
        $this->assertSame(PaymentStatus::Initiated, $oldPayment->fresh()->status);
        $this->assertSame(PaymentStatus::Success, $recentPayment->fresh()->status);
        $this->assertSame(BookingStatus::Expired, $recentBooking->fresh()->status);
    }

    #[Test]
    public function it_does_not_reconcile_attempts_on_pending_payment_or_confirmed_bookings(): void
    {
        // Arrange
        $pendingPayment = $this->makePendingBooking(['time_slot' => TimeSlot::Day]);
        $pendingAttempt = $this->makeAttempt($pendingPayment, PaymentProvider::Khalti);

        $confirmed = $this->makePendingBooking([
            'time_slot' => TimeSlot::Day,
            'event_date' => now()->addDays(11)->toDateString(),
        ]);
        $confirmed->update(['status' => BookingStatus::Confirmed, 'confirmed_at' => now()]);
        $confirmedAttempt = $this->makeAttempt($confirmed, PaymentProvider::Khalti);

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 0, 'updated' => 0], $summary);
        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::Initiated, $pendingAttempt->fresh()->status);
        $this->assertSame(PaymentStatus::Initiated, $confirmedAttempt->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $pendingPayment->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $confirmed->fresh()->status);
    }

    #[Test]
    public function it_skips_needs_review_flagged_attempts_on_expired_bookings(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => [
                'outcome' => PaymentOutcome::NeedsReview->value,
                'reason' => 'amount_mismatch',
            ],
        ]);

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 0, 'updated' => 0], $summary);
        Http::assertNothingSent();

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame(PaymentOutcome::NeedsReview->value, $freshPayment->response_payload['outcome']);
        $this->assertSame('amount_mismatch', $freshPayment->response_payload['reason']);
        $this->assertNull($booking->fresh()->notes);
    }

    #[Test]
    public function it_marks_a_payment_pending_when_the_provider_reports_pending(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 1, 'updated' => 1], $summary);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->notes);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_marks_a_payment_failed_when_esewa_reports_not_found(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'NOT_FOUND']);

        // Act
        $summary = app(ReconcileExpiredBookingPayments::class)->handle();

        // Assert
        $this->assertSame(['checked' => 1, 'updated' => 1], $summary);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function it_logs_and_continues_when_reconciling_one_payment_throws(): void
    {
        // Arrange
        $failingBooking = $this->makeExpiredBooking(['event_date' => now()->addDays(10)->toDateString()]);
        $failingPayment = $this->makeAttempt($failingBooking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($failingPayment, ['transaction_id' => 'KHALTI-TXN-FAIL']);

        $healthyBooking = $this->makeExpiredBooking(['event_date' => now()->addDays(11)->toDateString()]);
        $healthyPayment = $this->makeAttempt($healthyBooking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($healthyPayment);

        $failingBookingId = $failingBooking->getKey();

        Booking::retrieved(function (Booking $booking) use ($failingBookingId): void {
            if ($booking->getKey() === $failingBookingId && $booking->notes === null) {
                throw new RuntimeException('simulated persistence failure');
            }
        });

        Log::spy();

        try {
            // Act
            $summary = app(ReconcileExpiredBookingPayments::class)->handle();
        } finally {
            Booking::flushEventListeners();
        }

        // Assert
        $this->assertSame(['checked' => 1, 'updated' => 1], $summary);
        $this->assertSame(PaymentStatus::Initiated, $failingPayment->fresh()->status);
        $this->assertSame(PaymentStatus::Success, $healthyPayment->fresh()->status);

        Log::shouldHaveReceived('error')
            ->withArgs(function (string $message, array $context) use ($failingPayment): bool {
                return $message === 'payments.reconcile_failed'
                    && $context['payment_id'] === $failingPayment->getKey()
                    && $context['booking_id'] === $failingPayment->booking_id
                    && $context['provider'] === PaymentProvider::Khalti->value
                    && $context['exception'] === RuntimeException::class;
            })
            ->once();
    }

    #[Test]
    public function the_payments_reconcile_command_reconciles_and_prints_the_counts(): void
    {
        // Arrange
        $booking = $this->makeExpiredBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);
        $marker = "[payment:{$payment->id}:verified]";

        // Act & Assert
        $this->artisan('payments:reconcile')
            ->expectsOutput('Checked 1; updated 1.')
            ->assertSuccessful();

        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));

        $this->artisan('payments:reconcile')
            ->expectsOutput('Checked 0; updated 0.')
            ->assertSuccessful();

        Http::assertSentCount(1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeExpiredBooking(array $overrides = []): Booking
    {
        $booking = $this->makePendingBooking(array_merge(['time_slot' => TimeSlot::Day], $overrides));
        $booking->update(['status' => BookingStatus::Expired]);
        $booking->slots()->delete();

        return $booking->fresh();
    }
}
