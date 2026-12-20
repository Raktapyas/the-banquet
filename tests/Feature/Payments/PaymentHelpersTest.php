<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Payments\EsewaSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentHelpersTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function payment_is_flagged_for_review_only_when_response_outcome_is_needs_review(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        // Arrange: null response payload
        $this->assertFalse($payment->isFlaggedForReview());

        // Act / Assert: needs_review outcome
        $payment->response_payload = ['outcome' => 'needs_review', 'reason' => 'amount_mismatch'];
        $payment->save();
        $this->assertTrue($payment->isFlaggedForReview());

        // Act / Assert: other outcomes and missing key are not flagged
        $payment->response_payload = ['outcome' => 'pending'];
        $payment->save();
        $this->assertFalse($payment->isFlaggedForReview());

        $payment->response_payload = ['reason' => 'pending'];
        $payment->save();
        $this->assertFalse($payment->isFlaggedForReview());

        $payment->response_payload = null;
        $payment->save();
        $this->assertFalse($payment->isFlaggedForReview());
    }

    #[Test]
    public function payment_is_outstanding_only_for_unflagged_initiated_or_pending_statuses(): void
    {
        $booking = $this->makePendingBooking();

        $initiated = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $pending = $this->makeAttempt($booking, PaymentProvider::Esewa, ['status' => PaymentStatus::Pending]);
        $flaggedPending = $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => ['outcome' => 'needs_review', 'reason' => 'pidx_mismatch'],
        ]);
        $success = $this->makeAttempt($booking, PaymentProvider::Esewa, ['status' => PaymentStatus::Success]);
        $failed = $this->makeAttempt($booking, PaymentProvider::Esewa, ['status' => PaymentStatus::Failed]);
        $refunded = $this->makeAttempt($booking, PaymentProvider::Esewa, ['status' => PaymentStatus::Refunded]);

        $this->assertTrue($initiated->isOutstanding());
        $this->assertTrue($pending->isOutstanding());
        $this->assertFalse($flaggedPending->isOutstanding());
        $this->assertFalse($success->isOutstanding());
        $this->assertFalse($failed->isOutstanding());
        $this->assertFalse($refunded->isOutstanding());
    }

    #[Test]
    public function hold_is_active_then_lapses_when_the_hold_time_passes(): void
    {
        Carbon::setTestNow('2026-12-18 10:00:00');

        $booking = $this->makePendingBooking();

        $this->assertTrue($booking->holdIsActive());
        $this->assertFalse($booking->holdHasLapsed());

        // Exactly at expires_at the hold is lapsed, never both true.
        Carbon::setTestNow('2026-12-18 10:30:00');
        $this->assertFalse($booking->holdIsActive());
        $this->assertTrue($booking->holdHasLapsed());

        Carbon::setTestNow('2026-12-18 10:31:00');
        $this->assertFalse($booking->holdIsActive());
        $this->assertTrue($booking->holdHasLapsed());
    }

    #[Test]
    public function pending_payment_without_expiry_is_an_active_hold_forever(): void
    {
        Carbon::setTestNow('2026-12-18 10:00:00');

        $booking = $this->makePendingBooking(['expires_at' => null]);

        Carbon::setTestNow('2026-12-25 10:00:00');
        $this->assertTrue($booking->holdIsActive());
        $this->assertFalse($booking->holdHasLapsed());
    }

    #[Test]
    public function non_pending_payment_statuses_never_have_active_or_lapsed_holds(): void
    {
        Carbon::setTestNow('2026-12-18 10:00:00');

        $pastExpiry = [
            'expires_at' => now()->subMinutes(5),
        ];

        $confirmed = $this->makePendingBooking(array_merge($pastExpiry, [
            'status' => BookingStatus::Confirmed,
        ]));
        $pendingApproval = $this->makePendingBooking(array_merge($pastExpiry, [
            'status' => BookingStatus::PendingApproval,
        ]));
        $expired = $this->makePendingBooking(array_merge($pastExpiry, [
            'status' => BookingStatus::Expired,
        ]));

        foreach ([$confirmed, $pendingApproval, $expired] as $booking) {
            $this->assertFalse($booking->holdIsActive());
            $this->assertFalse($booking->holdHasLapsed());
        }
    }

    #[Test]
    public function append_note_once_appends_once_and_dedupes_on_second_call(): void
    {
        $booking = $this->makePendingBooking();
        $this->assertNull($booking->notes);

        $marker = "[payment:{$booking->getKey()}:review]";
        $text = 'Provider reported completed but consistency check failed.';

        $this->assertTrue($booking->appendNoteOnce($marker, $text));
        $this->assertSame($marker.' '.$text, $booking->fresh()->notes);

        $this->assertFalse($booking->appendNoteOnce($marker, $text));
        $this->assertFalse($booking->appendNoteOnce($marker, 'Different text for the same marker.'));
        $this->assertSame($marker.' '.$text, $booking->fresh()->notes);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
    }

    #[Test]
    public function append_note_once_separates_new_markers_with_a_blank_line(): void
    {
        $booking = $this->makePendingBooking();

        $this->assertTrue($booking->appendNoteOnce('[payment:1:review]', 'First note.'));
        $this->assertTrue($booking->appendNoteOnce('[payment:2:verified]', 'Second note.'));

        $this->assertSame(
            "[payment:1:review] First note.\n\n[payment:2:verified] Second note.",
            $booking->fresh()->notes
        );
    }

    #[Test]
    public function append_note_once_keeps_existing_notes_and_adds_a_blank_line(): void
    {
        $booking = $this->makePendingBooking(['notes' => 'Customer requested a vegetarian menu.']);

        $this->assertTrue($booking->appendNoteOnce('[payment:1:review]', 'Needs manual review.'));

        $this->assertSame(
            "Customer requested a vegetarian menu.\n\n[payment:1:review] Needs manual review.",
            $booking->fresh()->notes
        );
    }

    #[Test]
    public function booking_has_needs_review_payment_when_any_payment_is_flagged(): void
    {
        $booking = $this->makePendingBooking();
        $this->assertFalse($booking->hasNeedsReviewPayment());

        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->assertFalse($booking->fresh()->hasNeedsReviewPayment());

        $payment->status = PaymentStatus::Pending;
        $payment->response_payload = ['outcome' => 'needs_review', 'reason' => 'amount_mismatch'];
        $payment->save();

        $this->assertTrue(Booking::query()->findOrFail($booking->getKey())->hasNeedsReviewPayment());

        $loaded = Booking::query()->with('payments')->findOrFail($booking->getKey());
        $this->assertTrue($loaded->relationLoaded('payments'));
        $this->assertTrue($loaded->hasNeedsReviewPayment());
    }

    #[Test]
    public function booking_has_outstanding_payment_only_for_unflagged_initiated_or_pending_payments(): void
    {
        $booking = $this->makePendingBooking();

        $this->assertFalse($booking->hasOutstandingPayment());

        $this->makeAttempt($booking, PaymentProvider::Esewa, ['status' => PaymentStatus::Success]);
        $this->assertFalse($booking->fresh()->hasOutstandingPayment());

        $attempt = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->assertTrue($booking->fresh()->hasOutstandingPayment());

        // A flagged pending attempt is no longer outstanding.
        $attempt->status = PaymentStatus::Pending;
        $attempt->response_payload = ['outcome' => 'needs_review', 'reason' => 'pidx_mismatch'];
        $attempt->save();
        $this->assertFalse($booking->fresh()->hasOutstandingPayment());

        $this->makeAttempt($booking, PaymentProvider::Khalti, ['status' => PaymentStatus::Pending]);
        $this->assertTrue($booking->fresh()->hasOutstandingPayment());

        $loaded = Booking::query()->with('payments')->findOrFail($booking->getKey());
        $this->assertTrue($loaded->relationLoaded('payments'));
        $this->assertTrue($loaded->hasOutstandingPayment());
    }

    #[Test]
    public function fixtures_create_a_pending_booking_with_slot_and_default_attempts(): void
    {
        Carbon::setTestNow('2026-12-18 10:00:00');

        $booking = $this->makePendingBooking();

        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame('290000.00', $booking->total_amount);
        $this->assertSame('2026-12-18 10:30:00', $booking->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28', $booking->event_date->toDateString());
        $this->assertSame(1, $booking->slots()->count());

        $esewa = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->assertSame(PaymentProvider::Esewa, $esewa->provider);
        $this->assertSame('290000.00', $esewa->amount);
        $this->assertSame(PaymentStatus::Initiated, $esewa->status);
        $this->assertNull($esewa->provider_pidx);
        $this->assertNull($esewa->paid_at);
        $this->assertUuid($esewa->transaction_uuid);

        $khalti = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->assertSame(PaymentProvider::Khalti, $khalti->provider);
        $this->assertMatchesRegularExpression('/^PIDX-[A-Z0-9]{8}$/', (string) $khalti->provider_pidx);
        $this->assertNull($khalti->paid_at);
    }

    #[Test]
    public function esewa_callback_data_is_signed_and_applies_overrides_before_signing(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $encoded = $this->esewaCallbackData($payment, ['total_amount' => '1.00']);
        $decoded = json_decode((string) base64_decode($encoded, true), true);

        $this->assertIsArray($decoded);
        $this->assertSame('1.00', $decoded['total_amount']);
        $this->assertSame((string) $payment->transaction_uuid, $decoded['transaction_uuid']);
        $this->assertSame('0AWYOZ', $decoded['transaction_code']);
        $this->assertSame('COMPLETE', $decoded['status']);

        $names = explode(',', $decoded['signed_field_names']);
        $this->assertTrue(EsewaSignature::verify(
            $decoded,
            $names,
            (string) config('services.esewa.secret_key')
        ));

        $default = json_decode((string) base64_decode($this->esewaCallbackData($payment), true), true);
        $this->assertSame('290000.00', $default['total_amount']);
    }

    private function assertUuid(mixed $value): void
    {
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            (string) $value
        );
    }
}
