<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EsewaReturnTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    private const SUCCESS_CONFIRMED = 'Payment received. Your booking is confirmed.';

    private const SUCCESS_LATE = 'Payment received. This booking was no longer awaiting payment, so the venue will contact you about a refund or rebooking.';

    private const PENDING = 'We are waiting for payment confirmation from the provider. If you completed payment, do not pay again; check back shortly.';

    private const NEEDS_REVIEW = 'We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.';

    private const FAILED = 'Payment was not completed. No payment was confirmed; you can try again from your booking page.';

    private const REFUNDED = 'This payment was refunded. Contact the venue if you have questions.';

    private const INVALID = 'We could not verify the payment response. No changes were made to your booking; if you were charged, contact the venue.';

    private const IDEMPOTENT_CONFIRMED = 'This payment has already been received and your booking is confirmed.';

    private const IDEMPOTENT_FOLLOW_UP = 'This payment has already been received. The venue will contact you about a refund or rebooking.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function valid_signed_complete_callback_with_complete_status_confirms_payment_and_booking(): void
    {
        $booking = $this->makePendingBooking();
        $slotCount = $booking->slots()->count();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-1']);
        $data = $this->esewaCallbackData($payment);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $data,
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertNotNull($freshPayment->paid_at);
        $this->assertSame('REF-1', $freshPayment->provider_transaction_id);
        $this->assertSame('0AWYOZ', $freshPayment->response_payload['transaction_code']);
        $this->assertSame('COMPLETE', $freshPayment->response_payload['status']);
        $this->assertSame('COMPLETE', $freshPayment->response_payload['status_check']['status']);
        $this->assertSame('REF-1', $freshPayment->response_payload['status_check']['ref_id']);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Confirmed, $freshBooking->status);
        $this->assertNotNull($freshBooking->confirmed_at);
        $this->assertSame($slotCount, $freshBooking->slots()->count());
        $this->assertNull($freshBooking->notes);
        Http::assertSentCount(1);
    }

    #[Test]
    public function replaying_a_successful_return_is_idempotent_and_makes_no_further_http_call(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-1']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $this->get($url)->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $paidAt = $payment->fresh()->paid_at;
        $notes = $booking->fresh()->notes;

        $this->travel(5)->minutes();

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::IDEMPOTENT_CONFIRMED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertTrue($paidAt->equalTo($freshPayment->paid_at));
        $this->assertSame('REF-1', $freshPayment->provider_transaction_id);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame($notes, $booking->fresh()->notes);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function tampered_signature_is_invalid_and_leaves_payment_and_booking_untouched(): void
    {
        Log::spy();

        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $decoded = json_decode((string) base64_decode($this->esewaCallbackData($payment), true), true);
        $this->assertIsArray($decoded);
        $decoded['signature'] = base64_encode(str_repeat('x', 32));
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => base64_encode((string) json_encode($decoded)),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::INVALID);
        $response->assertSessionMissing('status');

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Initiated, $freshPayment->status);
        $this->assertNull($freshPayment->response_payload);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->notes);
        Http::assertNothingSent();

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $message === 'payment.verification_invalid'
            && $context['payment_id'] === $payment->id
            && $context['provider'] === 'esewa'
            && $context['reason'] === 'invalid_signature');
    }

    #[Test]
    public function malformed_base64_data_is_invalid_and_calls_no_status_api(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => '!!!not-base64!!!',
        ]);

        $response = $this->get($url);

        $response->assertSessionHas('error', self::INVALID);
        $this->assertSame(PaymentStatus::Initiated, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->response_payload);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function malformed_json_data_is_invalid_and_calls_no_status_api(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => base64_encode('{not-json'),
        ]);

        $response = $this->get($url);

        $response->assertSessionHas('error', self::INVALID);
        $this->assertSame(PaymentStatus::Initiated, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->response_payload);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function signed_complete_callback_with_amount_mismatch_is_flagged_needs_review_once_and_not_confirmed(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment, ['total_amount' => '1,000.0']),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NEEDS_REVIEW);

        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertTrue($freshPayment->isFlaggedForReview());
        $this->assertSame('needs_review', $freshPayment->response_payload['outcome']);
        $this->assertSame('amount_mismatch', $freshPayment->response_payload['reason']);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->confirmed_at);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertStringContainsString(
            'Provider reported completed for eSewa payment #'.$payment->id.' but consistency check "amount_mismatch" failed; booking not confirmed; manual review/refund decision required.',
            (string) $booking->fresh()->notes
        );
        Http::assertNothingSent();

        $this->get($url)->assertSessionHas('error', self::NEEDS_REVIEW);

        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function signed_complete_callback_with_transaction_uuid_mismatch_is_flagged_needs_review(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment, ['transaction_uuid' => 'someone-elses-uuid']),
        ]);

        $this->get($url)->assertSessionHas('error', self::NEEDS_REVIEW);

        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame('needs_review', $freshPayment->response_payload['outcome']);
        $this->assertSame('transaction_uuid_mismatch', $freshPayment->response_payload['reason']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        Http::assertNothingSent();
    }

    #[Test]
    public function signed_complete_callback_with_product_code_mismatch_is_flagged_needs_review(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment, ['product_code' => 'OTHER-PRODUCT']),
        ]);

        $this->get($url)->assertSessionHas('error', self::NEEDS_REVIEW);

        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame('needs_review', $freshPayment->response_payload['outcome']);
        $this->assertSame('product_code_mismatch', $freshPayment->response_payload['reason']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        Http::assertNothingSent();
    }

    #[Test]
    public function status_api_pending_records_payment_pending_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'PENDING']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::PENDING);
        $response->assertSessionMissing('status');

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame('PENDING', $freshPayment->response_payload['status_check']['status']);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->notes);
        Http::assertSentCount(1);
    }

    #[Test]
    public function unreachable_status_api_records_payment_pending_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        Http::fake([
            '*/api/epay/transaction/status*' => Http::failedConnection(),
        ]);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::PENDING);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame('provider_unreachable', $freshPayment->response_payload['status_check']['error']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function status_api_not_found_marks_payment_failed_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'NOT_FOUND']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::FAILED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Failed, $freshPayment->status);
        $this->assertSame('NOT_FOUND', $freshPayment->response_payload['status_check']['status']);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->confirmed_at);
        Http::assertSentCount(1);
    }

    #[Test]
    public function status_api_full_refund_marks_payment_refunded_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'FULL_REFUND']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::REFUNDED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Refunded, $freshPayment->status);
        $this->assertSame('FULL_REFUND', $freshPayment->response_payload['status_check']['status']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function failure_url_return_without_data_reconciles_through_status_api_and_confirms_when_complete(): void
    {
        $booking = $this->makePendingBooking();
        $slotCount = $booking->slots()->count();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-1']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertSame('REF-1', $freshPayment->provider_transaction_id);
        $this->assertSame('COMPLETE', $freshPayment->response_payload['status_check']['status']);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame($slotCount, $booking->slots()->count());
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/epay/transaction/status/'));
        Http::assertSentCount(1);
    }

    #[Test]
    public function failure_url_return_without_data_marks_payment_failed_when_status_api_reports_not_found(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'NOT_FOUND']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::FAILED);

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function verified_payment_after_hold_expired_records_success_and_single_follow_up_note(): void
    {
        $booking = $this->makePendingBooking();
        $booking->update(['status' => BookingStatus::Expired]);
        $booking->slots()->delete();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-1']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_LATE);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertNotNull($freshPayment->paid_at);
        $this->assertSame('REF-1', $freshPayment->provider_transaction_id);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        $this->assertNull($freshBooking->confirmed_at);
        $marker = "[payment:{$payment->id}:verified]";
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertSame(
            $marker.' Verified eSewa payment #'.$payment->id.' (NPR 290000.00) after the booking became Expired; manual follow-up required (possible refund or rebooking).',
            $freshBooking->notes
        );
        Http::assertSentCount(1);
    }

    #[Test]
    public function replaying_a_late_payment_return_is_idempotent_and_does_not_duplicate_the_verified_note(): void
    {
        $booking = $this->makePendingBooking();
        $booking->update(['status' => BookingStatus::Expired]);
        $booking->slots()->delete();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-1']);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $this->get($url)->assertSessionHas('status', self::SUCCESS_LATE);

        $paidAt = $payment->fresh()->paid_at;
        $notes = $booking->fresh()->notes;

        $this->travel(5)->minutes();

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::IDEMPOTENT_FOLLOW_UP);

        $freshPayment = $payment->fresh();
        $freshBooking = $booking->fresh();
        $marker = "[payment:{$payment->id}:verified]";
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertTrue($paidAt->equalTo($freshPayment->paid_at));
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame($notes, $freshBooking->notes);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function failure_url_return_on_already_failed_payment_is_idempotent_and_makes_no_http_call(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa, [
            'status' => PaymentStatus::Failed,
            'response_payload' => ['status_check' => ['status' => 'NOT_FOUND']],
        ]);

        $response = $this->get(route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', 'This payment was not completed. You can start a new payment from your booking page.');
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(['status_check' => ['status' => 'NOT_FOUND']], $payment->fresh()->response_payload);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function failure_url_return_on_already_refunded_payment_is_idempotent_and_makes_no_http_call(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa, [
            'status' => PaymentStatus::Refunded,
            'response_payload' => ['status_check' => ['status' => 'FULL_REFUND']],
        ]);

        $response = $this->get(route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::REFUNDED);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function failure_url_return_on_needs_review_payment_is_idempotent_and_does_not_duplicate_the_note(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa, [
            'status' => PaymentStatus::Pending,
            'response_payload' => [
                'outcome' => 'needs_review',
                'reason' => 'amount_mismatch',
                'status_check' => ['status' => 'COMPLETE'],
            ],
        ]);
        $marker = "[payment:{$payment->id}:review]";
        $booking->update(['notes' => $marker.' Provider reported completed but consistency check failed.']);
        $notesBefore = $booking->fresh()->notes;

        $response = $this->get(route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NEEDS_REVIEW);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertTrue($payment->fresh()->isFlaggedForReview());
        $this->assertSame($notesBefore, $booking->fresh()->notes);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function signed_data_replay_on_a_needs_review_esewa_payment_is_idempotent_and_makes_no_http_call(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $flaggedUrl = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment, ['total_amount' => '1,000.0']),
        ]);

        $this->get($flaggedUrl)->assertSessionHas('error', self::NEEDS_REVIEW);

        $payloadBefore = $payment->fresh()->response_payload;
        $notesBefore = $booking->fresh()->notes;
        $this->assertTrue($payment->fresh()->isFlaggedForReview());

        $this->fakeEsewaStatus($payment);
        $url = route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
            'data' => $this->esewaCallbackData($payment),
        ]);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NEEDS_REVIEW);
        Http::assertNothingSent();

        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertTrue($freshPayment->isFlaggedForReview());
        $this->assertSame($payloadBefore, $freshPayment->response_payload);
        $this->assertNull($freshPayment->paid_at);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertSame($notesBefore, $freshBooking->notes);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertStringNotContainsString("[payment:{$payment->id}:verified]", (string) $freshBooking->notes);
        $this->assertNull($freshBooking->confirmed_at);
    }

    #[Test]
    public function failure_url_return_on_already_successful_payment_is_idempotent_and_makes_no_http_call(): void
    {
        $booking = $this->makePendingBooking();
        $booking->update([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now()->subMinute(),
        ]);
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa, [
            'status' => PaymentStatus::Success,
            'paid_at' => now()->subMinute(),
            'provider_transaction_id' => 'REF-1',
            'response_payload' => ['status_check' => ['status' => 'COMPLETE', 'ref_id' => 'REF-1']],
        ]);
        $paidAt = $payment->paid_at;

        $response = $this->get(route('payments.esewa.return', [
            'transaction_uuid' => $payment->transaction_uuid,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::IDEMPOTENT_CONFIRMED);
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertTrue($paidAt->equalTo($payment->fresh()->paid_at));
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function unknown_transaction_uuid_returns_404(): void
    {
        $this->get(route('payments.esewa.return', ['transaction_uuid' => 'does-not-exist']))
            ->assertNotFound();
    }

    #[Test]
    public function missing_transaction_uuid_returns_404(): void
    {
        $this->get(route('payments.esewa.return'))->assertNotFound();
    }
}
