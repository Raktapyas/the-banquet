<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\TimeSlot;
use App\Models\Payment;
use App\Payments\EsewaSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StartPaymentTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    private const KHALTI_START_FAILED = 'We could not start the online payment with Khalti. Please try again.';

    private const ESEWA_UNAVAILABLE = 'Online payment with eSewa is currently unavailable. Please try again later.';

    private const KHALTI_UNAVAILABLE = 'Online payment with Khalti is currently unavailable. Please try again later.';

    private const HOLD_EXPIRED = 'This booking hold has expired. Please create a new booking to reserve the slot.';

    private const CONFIRMED = 'This booking is already confirmed. No further payment is needed.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function esewa_start_creates_an_initiated_payment_and_renders_the_auto_submit_form(): void
    {
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]));

        $response->assertOk();
        $response->assertViewIs('site.payments.redirect');
        $response->assertSee('Redirecting to eSewa', false);
        $response->assertSee('Continue to eSewa', false);
        $response->assertSee('action="https://rc-epay.esewa.com.np/api/epay/main/v2/form"', false);
        $response->assertSee('name="robots" content="noindex,nofollow"', false);
        $response->assertDontSee('test-esewa-secret', false);

        $payment = Payment::query()->sole();
        $this->assertSame(PaymentProvider::Esewa, $payment->provider);
        $this->assertSame(PaymentStatus::Initiated, $payment->status);
        $this->assertSame($booking->id, $payment->booking_id);
        $this->assertSame($booking->banquet_id, $payment->banquet_id);
        $this->assertSame('290000.00', $payment->amount);
        $this->assertSame('NPR', $payment->currency);
        $this->assertNotSame('', $payment->transaction_uuid);
        $this->assertNull($payment->provider_pidx);
        $this->assertNull($payment->provider_transaction_id);
        $this->assertNull($payment->paid_at);
        $this->assertNull($payment->response_payload);

        $uuid = $payment->transaction_uuid;
        $expectedSignature = EsewaSignature::sign([
            'total_amount' => '290000.00',
            'transaction_uuid' => $uuid,
            'product_code' => 'EPAYTEST',
        ], 'test-esewa-secret');

        $requestPayload = $payment->request_payload;
        $this->assertSame('290000.00', $requestPayload['amount']);
        $this->assertSame('290000.00', $requestPayload['total_amount']);
        $this->assertSame('0', $requestPayload['tax_amount']);
        $this->assertSame('0', $requestPayload['product_service_charge']);
        $this->assertSame('0', $requestPayload['product_delivery_charge']);
        $this->assertSame($uuid, $requestPayload['transaction_uuid']);
        $this->assertSame('EPAYTEST', $requestPayload['product_code']);
        $this->assertSame('total_amount,transaction_uuid,product_code', $requestPayload['signed_field_names']);
        $this->assertSame($expectedSignature, $requestPayload['signature']);
        $this->assertStringContainsString($uuid, $requestPayload['success_url']);
        $this->assertStringContainsString('/payments/esewa/return', $requestPayload['success_url']);
        $this->assertSame($requestPayload['success_url'], $requestPayload['failure_url']);
        $this->assertStringNotContainsString('test-esewa-secret', json_encode($requestPayload));

        $this->assertSame('https://rc-epay.esewa.com.np/api/epay/main/v2/form', $response->viewData('action'));
        $fields = $response->viewData('fields');
        $this->assertSame($requestPayload, $fields);
        $this->assertSame('eSewa', $response->viewData('provider')->label());
        $this->assertSame($booking->id, $response->viewData('booking')->id);

        foreach ($fields as $name => $value) {
            $response->assertSee('name="'.$name.'"', false);
            $response->assertSee('value="'.$value.'"', false);
        }

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertNull($freshBooking->confirmed_at);
        Http::assertNothingSent();
    }

    #[Test]
    public function khalti_start_initiates_a_payment_and_redirects_to_the_payment_url(): void
    {
        $this->fakeKhaltiInitiate();
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Khalti->value,
        ]));

        $response->assertRedirect('https://test.khalti.example/pay/PIDX-TEST-1');

        $payment = Payment::query()->sole();
        $this->assertSame(PaymentProvider::Khalti, $payment->provider);
        $this->assertSame(PaymentStatus::Initiated, $payment->status);
        $this->assertSame('PIDX-TEST-1', $payment->provider_pidx);
        $this->assertSame('290000.00', $payment->amount);
        $this->assertSame('NPR', $payment->currency);
        $this->assertNull($payment->paid_at);
        $this->assertNull($payment->provider_transaction_id);

        $this->assertSame(29000000, $payment->request_payload['amount']);
        $this->assertSame($payment->transaction_uuid, $payment->request_payload['purchase_order_id']);
        $this->assertSame('PIDX-TEST-1', $payment->response_payload['pidx']);
        $this->assertSame('https://test.khalti.example/pay/PIDX-TEST-1', $payment->response_payload['payment_url']);
        $this->assertStringNotContainsString('test-khalti-secret', json_encode($payment->request_payload));
        $this->assertStringNotContainsString('test-khalti-secret', json_encode($payment->response_payload));

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($payment): bool {
            return str_ends_with($request->url(), '/epayment/initiate/')
                && $request->hasHeader('Authorization', 'key test-khalti-secret')
                && $request->data()['amount'] === 29000000
                && $request->data()['purchase_order_id'] === $payment->transaction_uuid;
        });

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertNull($freshBooking->confirmed_at);
    }

    #[Test]
    public function khalti_non_successful_initiate_marks_the_payment_failed_and_retry_creates_a_new_attempt(): void
    {
        $this->fakeKhaltiInitiate([], 500);
        $booking = $this->makePendingBooking();
        $url = route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Khalti->value,
        ]);

        $response = $this->post($url);

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::KHALTI_START_FAILED);
        $response->assertSessionMissing('status');

        $first = Payment::query()->sole();
        $this->assertSame(PaymentStatus::Failed, $first->status);
        $this->assertNull($first->provider_pidx);
        $this->assertNull($first->paid_at);
        $this->assertNotEmpty($first->request_payload);
        $this->assertSame(29000000, $first->request_payload['amount']);
        $this->assertNotEmpty($first->response_payload);
        $this->assertSame('initiate_failed', $first->response_payload['error']);
        $this->assertSame(500, $first->response_payload['http_status']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);

        $retry = $this->post($url);

        $retry->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $retry->assertSessionHas('error', self::KHALTI_START_FAILED);
        $this->assertSame(2, Payment::query()->count());

        $firstAgain = $first->fresh();
        $this->assertSame(PaymentStatus::Failed, $firstAgain->status);
        $this->assertSame($first->transaction_uuid, $firstAgain->transaction_uuid);
        $this->assertSame($first->request_payload, $firstAgain->request_payload);
        $this->assertSame($first->response_payload, $firstAgain->response_payload);

        $second = Payment::query()->whereKeyNot($first->getKey())->sole();
        $this->assertNotSame($first->transaction_uuid, $second->transaction_uuid);
        $this->assertSame(PaymentStatus::Failed, $second->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(2);
    }

    #[Test]
    public function khalti_invalid_json_initiate_response_marks_the_payment_failed_and_redirects_with_an_error(): void
    {
        Http::fake([
            '*/epayment/initiate/*' => Http::response('not-json', 200),
        ]);
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Khalti->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::KHALTI_START_FAILED);

        $payment = Payment::query()->sole();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertNotEmpty($payment->request_payload);
        $this->assertSame('initiate_failed', $payment->response_payload['error']);
        $this->assertSame(200, $payment->response_payload['http_status']);
        $this->assertNull($payment->provider_pidx);
        $this->assertNull($payment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function khalti_connection_error_marks_the_payment_failed_and_redirects_with_an_error(): void
    {
        Http::fake([
            '*/epayment/initiate/*' => Http::failedConnection(),
        ]);
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Khalti->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::KHALTI_START_FAILED);

        $payment = Payment::query()->sole();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertSame(29000000, $payment->request_payload['amount']);
        $this->assertSame('unreachable', $payment->response_payload['error']);
        $this->assertNull($payment->provider_pidx);
        $this->assertNull($payment->paid_at);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertSentCount(1);
    }

    #[Test]
    public function a_second_esewa_start_creates_a_new_attempt_with_a_new_uuid_and_leaves_the_first_untouched(): void
    {
        $booking = $this->makePendingBooking();
        $url = route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]);

        $this->post($url)->assertOk();
        $first = Payment::query()->sole();

        $this->post($url)->assertOk();

        $this->assertSame(2, Payment::query()->count());

        $firstAgain = $first->fresh();
        $this->assertSame(PaymentStatus::Initiated, $firstAgain->status);
        $this->assertSame($first->transaction_uuid, $firstAgain->transaction_uuid);
        $this->assertSame($first->request_payload, $firstAgain->request_payload);
        $this->assertNull($firstAgain->response_payload);

        $second = Payment::query()->whereKeyNot($first->getKey())->sole();
        $this->assertSame(PaymentStatus::Initiated, $second->status);
        $this->assertNotSame($first->transaction_uuid, $second->transaction_uuid);
        $this->assertSame($second->transaction_uuid, $second->request_payload['transaction_uuid']);
        $this->assertSame('290000.00', $second->amount);
        $this->assertSame('NPR', $second->currency);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{0: BookingStatus, 1: string}>
     */
    public static function notPayableStatuses(): array
    {
        return [
            'confirmed' => [BookingStatus::Confirmed, 'This booking is already confirmed. No further payment is needed.'],
            'expired' => [BookingStatus::Expired, 'This booking hold has expired. Please create a new booking to reserve the slot.'],
            'pending approval' => [BookingStatus::PendingApproval, 'This booking is awaiting venue approval. Online payment is not available yet.'],
            'cancelled' => [BookingStatus::Cancelled, 'This booking is no longer active. Please create a new booking.'],
            'rejected' => [BookingStatus::Rejected, 'This booking is no longer active. Please create a new booking.'],
        ];
    }

    #[Test]
    #[DataProvider('notPayableStatuses')]
    public function a_not_payable_booking_is_refused_without_creating_a_payment(BookingStatus $status, string $message): void
    {
        $booking = $this->makePendingBooking(['status' => $status]);

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', $message);
        $response->assertSessionMissing('status');
        $this->assertSame(0, Payment::query()->count());
        Http::assertNothingSent();
    }

    #[Test]
    public function a_booking_with_a_needs_review_payment_refuses_new_attempts_without_creating_a_payment(): void
    {
        $booking = $this->makePendingBooking();
        $flagged = $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => [
                'outcome' => PaymentOutcome::NeedsReview->value,
                'reason' => 'amount_mismatch',
            ],
        ]);

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Khalti->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', 'A payment for this booking is already being reviewed. Please do not pay again; the venue will contact you.');
        $response->assertSessionMissing('status');

        $this->assertSame(1, Payment::query()->count());
        $freshFlagged = $flagged->fresh();
        $this->assertSame(PaymentStatus::Pending, $freshFlagged->status);
        $this->assertSame('needs_review', $freshFlagged->response_payload['outcome']);
        $this->assertSame('amount_mismatch', $freshFlagged->response_payload['reason']);
        $this->assertTrue($freshFlagged->isFlaggedForReview());
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function a_past_due_unpaid_hold_is_expired_before_starting_a_payment(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $this->assertSame(1, $booking->slots()->count());

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::HOLD_EXPIRED);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Expired, $freshBooking->status);
        $this->assertSame(0, $freshBooking->slots()->count());
        $this->assertNull($freshBooking->confirmed_at);
        $this->assertSame(0, Payment::query()->count());
        Http::assertNothingSent();
    }

    #[Test]
    public function a_past_due_hold_with_a_provider_completed_attempt_is_confirmed_during_reconciliation_and_refused(): void
    {
        $booking = $this->makePendingBooking([
            'expires_at' => now()->subMinute(),
            'time_slot' => TimeSlot::Day,
        ]);
        $attempt = $this->makeAttempt($booking, PaymentProvider::Khalti);
        $this->fakeKhaltiLookup($attempt);

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::CONFIRMED);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Confirmed, $freshBooking->status);
        $this->assertNotNull($freshBooking->confirmed_at);
        $this->assertSame(1, $freshBooking->slots()->count());

        $this->assertSame(1, Payment::query()->count());
        $freshAttempt = $attempt->fresh();
        $this->assertSame(PaymentStatus::Success, $freshAttempt->status);
        $this->assertNotNull($freshAttempt->paid_at);
        $this->assertSame('KHALTI-TXN-1', $freshAttempt->provider_transaction_id);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/epayment/lookup/'));
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/epayment/initiate/'));
    }

    #[Test]
    public function an_unknown_provider_segment_returns_404_without_creating_a_payment(): void
    {
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => 'paypal',
        ]));

        $response->assertNotFound();
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function an_unconfigured_esewa_gateway_is_refused_without_creating_a_payment(): void
    {
        Config::set('services.esewa.secret_key', '');
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::ESEWA_UNAVAILABLE);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function an_esewa_gateway_missing_its_product_code_is_refused_without_creating_a_payment(): void
    {
        Config::set('services.esewa.product_code', '');
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Esewa->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::ESEWA_UNAVAILABLE);
        $this->assertSame(0, Payment::query()->count());
        Http::assertNothingSent();
    }

    #[Test]
    public function an_unconfigured_khalti_gateway_is_refused_without_creating_a_payment(): void
    {
        Config::set('services.khalti.secret_key', '');
        $booking = $this->makePendingBooking();

        $response = $this->post(route('bookings.pay', [
            'booking' => $booking->booking_code,
            'provider' => PaymentProvider::Khalti->value,
        ]));

        $response->assertRedirect(route('bookings.show', ['booking' => $booking->booking_code]));
        $response->assertSessionHas('error', self::KHALTI_UNAVAILABLE);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        Http::assertNothingSent();
    }
}
