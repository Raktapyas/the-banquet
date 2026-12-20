<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\EsewaGateway;
use App\Payments\EsewaSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EsewaGatewayTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_implements_the_payment_gateway_contract_for_esewa(): void
    {
        $gateway = new EsewaGateway;

        $this->assertInstanceOf(PaymentGateway::class, $gateway);
        $this->assertSame(PaymentProvider::Esewa, $gateway->provider());
    }

    #[Test]
    public function is_configured_requires_both_product_code_and_secret(): void
    {
        $gateway = new EsewaGateway;

        $this->assertTrue($gateway->isConfigured());

        Config::set('services.esewa.product_code', '');
        $this->assertFalse($gateway->isConfigured());

        Config::set('services.esewa.product_code', 'EPAYTEST');
        Config::set('services.esewa.secret_key', '   ');
        $this->assertFalse($gateway->isConfigured());
    }

    #[Test]
    public function start_builds_the_esewa_form_action_and_required_fields(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $start = (new EsewaGateway)->start($payment);

        $this->assertTrue($start->isForm());
        $this->assertFalse($start->isFailed());
        $this->assertSame('https://rc-epay.esewa.com.np/api/epay/main/v2/form', $start->formAction);
        $this->assertSame($start->formFields, $start->requestPayload);

        $fields = $start->formFields;
        $this->assertSame('290000.00', $fields['amount']);
        $this->assertSame('290000.00', $fields['total_amount']);
        $this->assertSame('0', $fields['tax_amount']);
        $this->assertSame('0', $fields['product_service_charge']);
        $this->assertSame('0', $fields['product_delivery_charge']);
        $this->assertSame((string) $payment->transaction_uuid, $fields['transaction_uuid']);
        $this->assertSame('EPAYTEST', $fields['product_code']);
        $this->assertSame('total_amount,transaction_uuid,product_code', $fields['signed_field_names']);
    }

    #[Test]
    public function start_signs_total_amount_transaction_uuid_and_product_code_in_order(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $fields = (new EsewaGateway)->start($payment)->formFields;

        $this->assertSame(
            EsewaSignature::sign([
                'total_amount' => '290000.00',
                'transaction_uuid' => (string) $payment->transaction_uuid,
                'product_code' => 'EPAYTEST',
            ], 'test-esewa-secret'),
            $fields['signature']
        );
    }

    #[Test]
    public function start_points_success_and_failure_urls_to_the_esewa_return_route_with_the_uuid(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $fields = (new EsewaGateway)->start($payment)->formFields;

        $expected = route('payments.esewa.return', ['transaction_uuid' => $payment->transaction_uuid]);
        $this->assertSame($expected, $fields['success_url']);
        $this->assertSame($expected, $fields['failure_url']);
        $this->assertStringContainsString((string) $payment->transaction_uuid, $fields['success_url']);
        $this->assertStringContainsString('/payments/esewa/return', $fields['success_url']);
    }

    #[Test]
    public function start_payload_never_contains_the_secret_key(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $start = (new EsewaGateway)->start($payment);

        $this->assertStringNotContainsString('test-esewa-secret', json_encode($start->formFields));
        $this->assertStringNotContainsString('test-esewa-secret', json_encode($start->requestPayload));
        $this->assertNotContains('test-esewa-secret', $start->formFields);
    }

    #[Test]
    public function start_fails_when_the_gateway_is_unconfigured(): void
    {
        Config::set('services.esewa.secret_key', '');

        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $start = (new EsewaGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('gateway_unconfigured', $start->failureReason);
        $this->assertFalse($start->isForm());
    }

    #[Test]
    public function start_fails_with_invalid_amount_when_the_stored_amount_is_not_numeric(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $payment->amount = null;

        $start = (new EsewaGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('invalid_amount', $start->failureReason);
    }

    #[Test]
    public function verify_returns_succeeded_with_ref_id_and_combined_payload_for_valid_complete_callback_and_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-123']);
        $callback = ['data' => $this->esewaCallbackData($payment)];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('REF-123', $verification->providerTransactionId);
        $this->assertNull($verification->reason);
        $this->assertSame('0AWYOZ', $verification->responsePayload['transaction_code']);
        $this->assertSame('COMPLETE', $verification->responsePayload['status']);
        $this->assertSame('COMPLETE', $verification->responsePayload['status_check']['status']);
        $this->assertSame('REF-123', $verification->responsePayload['status_check']['ref_id']);
        $this->assertStringNotContainsString('test-esewa-secret', json_encode($verification->responsePayload));
        $this->assertStatusApiCalledWith($payment);
        Http::assertSentCount(1);
    }

    #[Test]
    public function verify_falls_back_to_transaction_code_when_ref_id_is_empty(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => '', 'transaction_code' => 'TC-999']);
        $callback = ['data' => $this->esewaCallbackData($payment)];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('TC-999', $verification->providerTransactionId);
    }

    #[Test]
    public function verify_returns_invalid_for_a_tampered_signature_without_calling_the_status_api(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $decoded = $this->decodeCallback($this->esewaCallbackData($payment));
        $decoded['signature'] = base64_encode(str_repeat('x', 32));
        $callback = ['data' => base64_encode((string) json_encode($decoded))];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('invalid_signature', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_for_malformed_base64_data_without_calling_the_status_api(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $verification = (new EsewaGateway)->verify($payment, ['data' => '!!!not-base64!!!']);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('malformed_payload', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_for_malformed_json_data_without_calling_the_status_api(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $verification = (new EsewaGateway)->verify($payment, ['data' => base64_encode('{not-json')]);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('malformed_payload', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_when_data_is_present_but_not_a_string(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $verification = (new EsewaGateway)->verify($payment, ['data' => ['not', 'a', 'string']]);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('malformed_payload', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_when_signed_field_names_is_missing_or_empty(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $callback = ['data' => $this->esewaCallbackData($payment, ['signed_field_names' => ''])];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('invalid_signature', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_when_the_signature_is_missing(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $decoded = $this->decodeCallback($this->esewaCallbackData($payment));
        unset($decoded['signature']);
        $callback = ['data' => base64_encode((string) json_encode($decoded))];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('invalid_signature', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_needs_review_for_signed_complete_callback_with_amount_mismatch_without_http(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $callback = ['data' => $this->esewaCallbackData($payment, ['total_amount' => '1,000.0'])];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
        $this->assertSame('1,000.0', $verification->responsePayload['total_amount']);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_needs_review_for_signed_complete_callback_with_transaction_uuid_mismatch_without_http(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $callback = ['data' => $this->esewaCallbackData($payment, ['transaction_uuid' => 'someone-elses-uuid'])];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('transaction_uuid_mismatch', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_needs_review_for_signed_complete_callback_with_product_code_mismatch_without_http(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $callback = ['data' => $this->esewaCallbackData($payment, ['product_code' => 'OTHER-PRODUCT'])];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('product_code_mismatch', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_failed_for_a_validly_signed_non_complete_callback_without_http(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $callback = ['data' => $this->esewaCallbackData($payment, ['status' => 'PENDING'])];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('callback_not_complete', $verification->reason);
        $this->assertSame('PENDING', $verification->responsePayload['status']);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_pending_when_the_gateway_is_unconfigured_without_http(): void
    {
        Config::set('services.esewa.secret_key', '');

        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $verification = (new EsewaGateway)->verify($payment, ['data' => $this->esewaCallbackData($payment)]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('gateway_unconfigured', $verification->reason);
        $this->assertSame([], $verification->responsePayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_falls_back_to_a_signature_query_parameter_when_the_decoded_payload_has_none(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $decoded = $this->decodeCallback($this->esewaCallbackData($payment));
        $signature = $decoded['signature'];
        unset($decoded['signature']);
        $this->fakeEsewaStatus($payment);
        $callback = [
            'data' => base64_encode((string) json_encode($decoded)),
            'signature' => $signature,
        ];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
    }

    #[Test]
    public function invalid_callback_logs_a_warning_without_leaking_callback_data_or_secret(): void
    {
        Log::spy();

        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $callback = ['data' => '!!!not-base64!!!'];

        (new EsewaGateway)->verify($payment, $callback);

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) use ($payment): bool {
            $encodedContext = (string) json_encode($context);

            return $message === 'esewa.callback_invalid'
                && $context['payment_id'] === $payment->getKey()
                && $context['provider'] === 'esewa'
                && $context['reason'] === 'malformed_payload'
                && $context['callback_keys'] === ['data']
                && ! str_contains($encodedContext, 'not-base64')
                && ! str_contains($encodedContext, 'test-esewa-secret');
        });
    }

    #[Test]
    public function verify_returns_needs_review_when_status_api_complete_has_amount_mismatch(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['total_amount' => '1.00']);
        $callback = ['data' => $this->esewaCallbackData($payment)];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
        $this->assertSame('1.00', $verification->responsePayload['status_check']['total_amount']);
        $this->assertSame('COMPLETE', $verification->responsePayload['status']);
        $this->assertStatusApiCalledWith($payment);
        Http::assertSentCount(1);
    }

    #[Test]
    public function verify_returns_needs_review_when_status_api_complete_has_transaction_uuid_mismatch(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['transaction_uuid' => 'another-uuid']);
        $callback = ['data' => $this->esewaCallbackData($payment)];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('transaction_uuid_mismatch', $verification->reason);
        $this->assertNull($verification->providerTransactionId);
    }

    #[Test]
    public function verify_returns_needs_review_when_status_api_complete_has_product_code_mismatch(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['product_code' => 'OTHER-PRODUCT']);
        $callback = ['data' => $this->esewaCallbackData($payment)];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('product_code_mismatch', $verification->reason);
    }

    #[Test]
    public function verify_uses_the_product_code_stored_on_the_payment_attempt(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa, [
            'request_payload' => ['product_code' => 'STORED-CODE'],
        ]);
        $this->fakeEsewaStatus($payment, ['product_code' => 'STORED-CODE']);
        $callback = ['data' => $this->esewaCallbackData($payment, ['product_code' => 'STORED-CODE'])];

        $verification = (new EsewaGateway)->verify($payment, $callback);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'product_code=STORED-CODE'));
    }

    #[Test]
    public function verify_without_data_key_delegates_to_status_api_and_succeeds_when_complete_matches(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-FAILURE-URL']);

        $verification = (new EsewaGateway)->verify($payment, ['transaction_uuid' => (string) $payment->transaction_uuid]);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('REF-FAILURE-URL', $verification->providerTransactionId);
        $this->assertSame('COMPLETE', $verification->responsePayload['status_check']['status']);
        $this->assertStatusApiCalledWith($payment);
        Http::assertSentCount(1);
    }

    #[Test]
    public function verify_without_data_key_delegates_to_status_api_and_fails_when_not_found(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'NOT_FOUND']);

        $verification = (new EsewaGateway)->verify($payment, []);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('provider_not_found', $verification->reason);
        Http::assertSentCount(1);
    }

    #[Test]
    public function reconcile_returns_succeeded_when_status_api_complete_matches(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['ref_id' => 'REF-RECONCILE']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('REF-RECONCILE', $verification->providerTransactionId);
        $this->assertSame('290000.00', $verification->responsePayload['status_check']['total_amount']);
        $this->assertStatusApiCalledWith($payment);
        Http::assertSentCount(1);
    }

    #[Test]
    public function reconcile_returns_needs_review_when_status_api_complete_mismatches(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['total_amount' => '1.00']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_pending_for_pending_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'PENDING']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_pending', $verification->reason);
        $this->assertSame('PENDING', $verification->responsePayload['status_check']['status']);
    }

    #[Test]
    public function reconcile_returns_pending_for_ambiguous_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'AMBIGUOUS']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_pending', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_failed_for_not_found_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'NOT_FOUND']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('provider_not_found', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_failed_for_canceled_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'CANCELED']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('provider_canceled', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_refunded_for_full_refund_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'FULL_REFUND']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Refunded, $verification->outcome);
        $this->assertSame('provider_refunded', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_refunded_for_partial_refund_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'PARTIAL_REFUND']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Refunded, $verification->outcome);
        $this->assertSame('provider_refunded', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_pending_with_safe_marker_on_http_error_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        Http::fake([
            '*/api/epay/transaction/status*' => Http::response('<html>Server Error</html>', 500),
        ]);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('status_check_error', $verification->reason);
        $this->assertSame(
            ['status_check' => ['http_status' => 500, 'error' => 'status_check_error']],
            $verification->responsePayload
        );
    }

    #[Test]
    public function reconcile_returns_pending_with_provider_error_object(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        Http::fake([
            '*/api/epay/transaction/status*' => Http::response([
                'code' => 0,
                'error_message' => 'Invalid transaction',
            ]),
        ]);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('status_check_error', $verification->reason);
        $this->assertSame('Invalid transaction', $verification->responsePayload['status_check']['error_message']);
    }

    #[Test]
    public function reconcile_returns_pending_with_non_json_body(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        Http::fake([
            '*/api/epay/transaction/status*' => Http::response('not-json', 200),
        ]);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('status_check_error', $verification->reason);
        $this->assertSame(['status_check' => ['error' => 'status_check_error']], $verification->responsePayload);
    }

    #[Test]
    public function reconcile_returns_pending_when_the_provider_is_unreachable(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        Http::fake([
            '*/api/epay/transaction/status*' => Http::failedConnection(),
        ]);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_unreachable', $verification->reason);
        $this->assertSame(
            ['status_check' => ['error' => 'provider_unreachable']],
            $verification->responsePayload
        );
    }

    #[Test]
    public function reconcile_returns_pending_for_an_unknown_status(): void
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment, ['status' => 'SOMETHING_NEW']);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('unknown_status', $verification->reason);
        $this->assertSame('SOMETHING_NEW', $verification->responsePayload['status_check']['status']);
    }

    #[Test]
    public function reconcile_returns_pending_when_the_gateway_is_unconfigured_without_http(): void
    {
        Config::set('services.esewa.secret_key', '');

        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);

        $verification = (new EsewaGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('gateway_unconfigured', $verification->reason);
        $this->assertSame([], $verification->responsePayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function reconcile_uses_the_configured_base_url_at_call_time(): void
    {
        Config::set('services.esewa.base_url', 'https://sandbox.esewa.test/');

        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Esewa);
        $this->fakeEsewaStatus($payment);

        (new EsewaGateway)->reconcile($payment);

        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://sandbox.esewa.test/api/epay/transaction/status/'
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeCallback(string $encoded): array
    {
        $decoded = json_decode((string) base64_decode($encoded, true), true);

        $this->assertIsArray($decoded);

        return $decoded;
    }

    private function assertStatusApiCalledWith(Payment $payment): void
    {
        Http::assertSent(function ($request) use ($payment): bool {
            $url = $request->url();

            if ($request->method() !== 'GET') {
                return false;
            }

            if (! str_starts_with($url, 'https://rc-epay.esewa.com.np/api/epay/transaction/status/')) {
                return false;
            }

            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            return ($query['product_code'] ?? null) === 'EPAYTEST'
                && ($query['total_amount'] ?? null) === (string) $payment->amount
                && ($query['transaction_uuid'] ?? null) === (string) $payment->transaction_uuid;
        });
    }
}
