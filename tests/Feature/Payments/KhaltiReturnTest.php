<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\Amount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KhaltiReturnTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    private const SUCCESS_CONFIRMED = 'Payment received. Your booking is confirmed.';

    private const SUCCESS_LATE = 'Payment received. This booking was no longer awaiting payment, so the venue will contact you about a refund or rebooking.';

    private const PENDING = 'We are waiting for payment confirmation from the provider. If you completed payment, do not pay again; check back shortly.';

    private const NEEDS_REVIEW = 'We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.';

    private const FAILED = 'Payment was not completed. No payment was confirmed; you can try again from your booking page.';

    private const REFUNDED = 'This payment was refunded. Contact the venue if you have questions.';

    private const IDEMPOTENT_CONFIRMED = 'This payment has already been received and your booking is confirmed.';

    private const IDEMPOTENT_FOLLOW_UP = 'This payment has already been received. The venue will contact you about a refund or rebooking.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function lookup_completed_with_matching_paisa_amount_confirms_payment_and_booking(): void
    {
        $booking = $this->makePendingBooking();
        $slotCount = $booking->slots()->count();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertNotNull($freshPayment->paid_at);
        $this->assertSame('KHALTI-TXN-1', $freshPayment->provider_transaction_id);
        $this->assertSame('Completed', $freshPayment->response_payload['lookup']['status']);
        $this->assertSame(29000000, $freshPayment->response_payload['lookup']['total_amount']);
        $this->assertSame((string) $payment->provider_pidx, $freshPayment->response_payload['callback']['pidx']);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Confirmed, $freshBooking->status);
        $this->assertNotNull($freshBooking->confirmed_at);
        $this->assertSame($slotCount, $freshBooking->slots()->count());
        $this->assertNull($freshBooking->notes);
        Http::assertSentCount(1);
    }

    #[Test]
    public function callback_status_pending_and_callback_amounts_are_ignored_when_lookup_is_completed(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['transaction_id' => 'KHALTI-TXN-IGNORED-STATUS']);

        $response = $this->get($this->callbackUrl($payment, [
            'status' => 'Pending',
            'amount' => '1',
            'total_amount' => '1',
        ]));

        $response->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertSame('KHALTI-TXN-IGNORED-STATUS', $freshPayment->provider_transaction_id);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(29000000, $freshPayment->response_payload['lookup']['total_amount']);
        Http::assertSentCount(1);
    }

    #[Test]
    public function replaying_a_successful_khalti_return_is_idempotent_and_makes_no_second_lookup(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);
        $url = $this->callbackUrl($payment);

        $this->get($url)->assertSessionHas('status', self::SUCCESS_CONFIRMED);

        $paidAt = $payment->fresh()->paid_at;

        $this->travel(5)->minutes();

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::IDEMPOTENT_CONFIRMED);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertTrue($paidAt->equalTo($freshPayment->paid_at));
        $this->assertSame('KHALTI-TXN-1', $freshPayment->provider_transaction_id);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->notes);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_pending_records_payment_pending_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::PENDING);
        $response->assertSessionMissing('status');

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame('Pending', $freshPayment->response_payload['lookup']['status']);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->notes);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_initiated_records_payment_pending_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Initiated']);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::PENDING);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame('Initiated', $payment->fresh()->response_payload['lookup']['status']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_user_canceled_records_payment_failed(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'User canceled']);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::FAILED);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_expired_records_payment_failed(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Expired']);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::FAILED);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_refunded_records_payment_refunded(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Refunded']);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::REFUNDED);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_partially_refunded_records_payment_refunded(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['status' => 'Partially Refunded']);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::REFUNDED);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_http_error_records_payment_pending_and_leaves_booking_pending_payment(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        Http::fake([
            '*/epayment/lookup/*' => Http::response(['detail' => 'error'], 500),
        ]);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::PENDING);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertSame(500, $freshPayment->response_payload['lookup']['http_status']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_invalid_json_records_payment_pending(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        Http::fake([
            '*/epayment/lookup/*' => Http::response('not-json', 200),
        ]);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::PENDING);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame('lookup_error', $payment->fresh()->response_payload['lookup']['error']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function unreachable_lookup_records_payment_pending(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        Http::fake([
            '*/epayment/lookup/*' => Http::failedConnection(),
        ]);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertSessionHas('error', self::PENDING);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame('provider_unreachable', $payment->fresh()->response_payload['lookup']['error']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_completed_with_callback_purchase_order_mismatch_is_flagged_needs_review_once(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);
        $url = $this->callbackUrl($payment, ['purchase_order_id' => 'OTHER-ORDER']);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NEEDS_REVIEW);

        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertTrue($freshPayment->isFlaggedForReview());
        $this->assertSame('needs_review', $freshPayment->response_payload['outcome']);
        $this->assertSame('order_id_mismatch', $freshPayment->response_payload['reason']);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->confirmed_at);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertStringContainsString(
            'Provider reported completed for Khalti payment #'.$payment->id.' but consistency check "order_id_mismatch" failed; booking not confirmed; manual review/refund decision required.',
            (string) $booking->fresh()->notes
        );
        Http::assertSentCount(1);

        $this->get($url)->assertSessionHas('error', self::NEEDS_REVIEW);

        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function lookup_completed_with_amount_mismatch_is_flagged_needs_review_once(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['total_amount' => 1]);

        $response = $this->get($this->callbackUrl($payment));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::NEEDS_REVIEW);

        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";
        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertTrue($freshPayment->isFlaggedForReview());
        $this->assertSame('needs_review', $freshPayment->response_payload['outcome']);
        $this->assertSame('amount_mismatch', $freshPayment->response_payload['reason']);
        $this->assertSame(1, $freshPayment->response_payload['lookup']['total_amount']);
        $this->assertNull($freshPayment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->confirmed_at);
        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertStringContainsString(
            'Provider reported completed for Khalti payment #'.$payment->id.' but consistency check "amount_mismatch" failed; booking not confirmed; manual review/refund decision required.',
            (string) $booking->fresh()->notes
        );
        Http::assertSentCount(1);

        $this->get($this->callbackUrl($payment))->assertSessionHas('error', self::NEEDS_REVIEW);

        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function replaying_a_needs_review_khalti_return_with_a_matching_lookup_keeps_the_flag_and_payload(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment, ['total_amount' => 1]);
        $url = $this->callbackUrl($payment);

        $this->get($url)->assertSessionHas('error', self::NEEDS_REVIEW);

        $payloadBefore = $payment->fresh()->response_payload;
        $notesBefore = $booking->fresh()->notes;
        $this->assertTrue($payment->fresh()->isFlaggedForReview());

        $this->fakeKhaltiLookup($payment);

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
        $this->assertNull($freshPayment->provider_transaction_id);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertSame($notesBefore, $freshBooking->notes);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertStringNotContainsString("[payment:{$payment->id}:verified]", (string) $freshBooking->notes);
        $this->assertNull($freshBooking->confirmed_at);
    }

    #[Test]
    public function verified_payment_on_expired_booking_records_success_and_single_follow_up_note(): void
    {
        $booking = $this->makePendingBooking();
        $booking->update(['status' => BookingStatus::Expired]);
        $booking->slots()->delete();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($payment);
        $url = $this->callbackUrl($payment);

        $response = $this->get($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('status', self::SUCCESS_LATE);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Success, $freshPayment->status);
        $this->assertNotNull($freshPayment->paid_at);
        $this->assertSame('KHALTI-TXN-1', $freshPayment->provider_transaction_id);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        $this->assertNull($freshBooking->confirmed_at);
        $marker = "[payment:{$payment->id}:verified]";
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertSame(
            $marker.' Verified Khalti payment #'.$payment->id.' (NPR 290000.00) after the booking became Expired; manual follow-up required (possible refund or rebooking).',
            $freshBooking->notes
        );
        Http::assertSentCount(1);

        $this->travel(5)->minutes();

        $this->get($url)->assertSessionHas('status', self::IDEMPOTENT_FOLLOW_UP);

        $this->assertSame(1, substr_count((string) $booking->fresh()->notes, $marker));
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function unknown_pidx_returns_404(): void
    {
        $this->get(route('payments.khalti.return', ['pidx' => 'UNKNOWN-PIDX']))
            ->assertNotFound();
    }

    #[Test]
    public function missing_pidx_returns_404(): void
    {
        $this->get(route('payments.khalti.return'))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function callbackUrl(Payment $payment, array $overrides = []): string
    {
        /** @var Booking $booking */
        $booking = $payment->booking;

        return route('payments.khalti.return', array_merge([
            'pidx' => $payment->provider_pidx,
            'status' => 'Completed',
            'transaction_id' => 'KHALTI-TXN-1',
            'tidx' => 'KHALTI-TXN-1',
            'amount' => (string) Amount::toPaisa((string) $payment->amount),
            'total_amount' => (string) Amount::toPaisa((string) $payment->amount),
            'mobile' => (string) $booking->customer_phone,
            'purchase_order_id' => (string) $payment->transaction_uuid,
            'purchase_order_name' => 'Booking '.$booking->booking_code,
        ], $overrides));
    }
}
