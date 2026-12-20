<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\EsewaGateway;
use App\Payments\KhaltiGateway;
use App\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KhaltiGatewayTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_implements_the_payment_gateway_contract_for_khalti(): void
    {
        $gateway = new KhaltiGateway;

        $this->assertInstanceOf(PaymentGateway::class, $gateway);
        $this->assertSame(PaymentProvider::Khalti, $gateway->provider());
    }

    #[Test]
    public function is_configured_requires_a_non_empty_trimmed_secret(): void
    {
        $gateway = new KhaltiGateway;

        $this->assertTrue($gateway->isConfigured());

        Config::set('services.khalti.secret_key', '');
        $this->assertFalse($gateway->isConfigured());

        Config::set('services.khalti.secret_key', '   ');
        $this->assertFalse($gateway->isConfigured());
    }

    #[Test]
    public function start_posts_the_expected_payload_to_the_initiate_endpoint(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiInitiate();

        (new KhaltiGateway)->start($payment);

        Http::assertSent(function (Request $request) use ($payment): bool {
            if ($request->method() !== 'POST' || ! str_contains($request->url(), '/epayment/initiate/')) {
                return false;
            }

            return $request->data() === [
                'return_url' => route('payments.khalti.return'),
                'website_url' => (string) config('app.url'),
                'amount' => 29000000,
                'purchase_order_id' => (string) $payment->transaction_uuid,
                'purchase_order_name' => 'Booking '.$payment->booking->booking_code,
                'customer_info' => [
                    'name' => 'Sita Rai',
                    'email' => 'sita@example.test',
                    'phone' => '9800000000',
                ],
            ];
        });
        Http::assertSentCount(1);
    }

    #[Test]
    public function start_sends_the_secret_only_in_the_authorization_header(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiInitiate();

        (new KhaltiGateway)->start($payment);

        Http::assertSent(function (Request $request): bool {
            $body = (string) json_encode($request->data());

            return $request->hasHeader('Authorization', 'key test-khalti-secret')
                && $request->hasHeader('Accept', 'application/json')
                && ! str_contains($body, 'test-khalti-secret');
        });
    }

    #[Test]
    public function start_returns_a_redirect_with_the_pidx_and_payment_url(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiInitiate();

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isRedirect());
        $this->assertFalse($start->isFailed());
        $this->assertSame('https://test.khalti.example/pay/PIDX-TEST-1', $start->redirectUrl);
        $this->assertSame('PIDX-TEST-1', $start->pidx);
        $this->assertSame('PIDX-TEST-1', $start->responsePayload['pidx']);
        $this->assertSame('https://test.khalti.example/pay/PIDX-TEST-1', $start->responsePayload['payment_url']);
        $this->assertSame(1800, $start->responsePayload['expires_in']);
        $this->assertArrayHasKey('expires_at', $start->responsePayload);
        $this->assertSame(29000000, $start->requestPayload['amount']);
        $this->assertStringNotContainsString('test-khalti-secret', (string) json_encode($start->requestPayload));
        $this->assertStringNotContainsString('test-khalti-secret', (string) json_encode($start->responsePayload));
    }

    #[Test]
    public function start_omits_empty_optional_customer_info_fields(): void
    {
        $payment = $this->makeKhaltiPayment([
            'customer_email' => null,
            'customer_phone' => '',
        ]);
        $this->fakeKhaltiInitiate();

        (new KhaltiGateway)->start($payment);

        Http::assertSent(function (Request $request): bool {
            return ($request->data()['customer_info'] ?? null) === [
                'name' => 'Sita Rai',
            ];
        });
    }

    #[Test]
    public function start_omits_customer_info_entirely_when_the_booking_has_no_contact_details(): void
    {
        $payment = $this->makeKhaltiPayment([
            'customer_name' => '',
            'customer_email' => '',
            'customer_phone' => '',
        ]);
        $this->fakeKhaltiInitiate();

        (new KhaltiGateway)->start($payment);

        Http::assertSent(fn (Request $request): bool => ! array_key_exists('customer_info', $request->data()));
    }

    #[Test]
    public function start_fails_when_the_gateway_is_unconfigured_without_http(): void
    {
        Config::set('services.khalti.secret_key', '');

        $payment = $this->makeKhaltiPayment();

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('gateway_unconfigured', $start->failureReason);
        $this->assertSame([], $start->responsePayload);
        $this->assertSame((string) $payment->transaction_uuid, $start->requestPayload['purchase_order_id']);
        Http::assertNothingSent();
    }

    #[Test]
    public function start_fails_with_invalid_amount_without_http(): void
    {
        $payment = $this->makeKhaltiPayment();
        $payment->amount = null;

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('invalid_amount', $start->failureReason);
        $this->assertSame([], $start->responsePayload);
        $this->assertArrayNotHasKey('amount', $start->requestPayload);
        $this->assertSame((string) $payment->transaction_uuid, $start->requestPayload['purchase_order_id']);
        Http::assertNothingSent();
    }

    #[Test]
    public function start_fails_with_payload_build_failure_without_http_or_request_payload(): void
    {
        $payment = $this->makeKhaltiPayment();

        Config::set('app.url', new \stdClass);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_failed', $start->failureReason);
        $this->assertSame(['error' => 'payload_build_failed'], $start->responsePayload);
        $this->assertSame([], $start->requestPayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function start_returns_failed_when_the_provider_responds_with_an_error_status(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiInitiate(['error' => 'Invalid payload'], 400);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_failed', $start->failureReason);
        $this->assertSame('initiate_failed', $start->responsePayload['error']);
        $this->assertSame(400, $start->responsePayload['http_status']);
        $this->assertSame('Invalid payload', $start->responsePayload['response']['error']);
        $this->assertSame(29000000, $start->requestPayload['amount']);
    }

    #[Test]
    public function start_returns_failed_when_the_provider_returns_invalid_json(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/initiate/*' => Http::response('not-json', 200),
        ]);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_failed', $start->failureReason);
        $this->assertSame(
            ['error' => 'initiate_failed', 'http_status' => 200],
            $start->responsePayload
        );
    }

    #[Test]
    public function start_returns_failed_when_the_response_json_is_not_an_object(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/initiate/*' => Http::response('"unexpected"', 200),
        ]);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_failed', $start->failureReason);
        $this->assertArrayNotHasKey('response', $start->responsePayload);
    }

    #[Test]
    public function start_returns_failed_when_the_response_is_missing_pidx(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiInitiate(['pidx' => '']);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_failed', $start->failureReason);
        $this->assertSame(200, $start->responsePayload['http_status']);
    }

    #[Test]
    public function start_returns_failed_when_the_response_is_missing_payment_url(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiInitiate(['payment_url' => '   ']);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_failed', $start->failureReason);
        $this->assertArrayHasKey('response', $start->responsePayload);
        $this->assertSame('   ', $start->responsePayload['response']['payment_url']);
    }

    #[Test]
    public function start_returns_failed_when_the_provider_is_unreachable(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/initiate/*' => Http::failedConnection(),
        ]);

        $start = (new KhaltiGateway)->start($payment);

        $this->assertTrue($start->isFailed());
        $this->assertSame('initiate_unreachable', $start->failureReason);
        $this->assertSame(['error' => 'unreachable'], $start->responsePayload);
        $this->assertSame(29000000, $start->requestPayload['amount']);
    }

    #[Test]
    public function verify_returns_succeeded_for_a_completed_lookup_even_when_callback_status_is_pending(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'status' => 'Pending',
        ]);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('KHALTI-TXN-1', $verification->providerTransactionId);
        $this->assertNull($verification->reason);
        $this->assertSame('Completed', $verification->responsePayload['lookup']['status']);
        $this->assertSame('Pending', $verification->responsePayload['callback']['status']);
        Http::assertSentCount(1);
    }

    #[Test]
    public function verify_returns_succeeded_when_the_callback_status_is_user_canceled_but_lookup_is_completed(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'status' => 'User canceled',
        ]);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('User canceled', $verification->responsePayload['callback']['status']);
    }

    #[Test]
    public function verify_sends_the_stored_pidx_to_the_lookup_endpoint(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        Http::assertSent(function (Request $request) use ($payment): bool {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/epayment/lookup/')
                && $request->data() === ['pidx' => (string) $payment->provider_pidx]
                && $request->hasHeader('Authorization', 'key test-khalti-secret')
                && $request->hasHeader('Accept', 'application/json');
        });
        Http::assertSentCount(1);
    }

    #[Test]
    public function verify_returns_pending_for_a_pending_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_pending', $verification->reason);
        $this->assertSame('Pending', $verification->responsePayload['lookup']['status']);
    }

    #[Test]
    public function verify_returns_pending_for_an_initiated_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Initiated']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_pending', $verification->reason);
    }

    #[Test]
    public function verify_returns_refunded_for_a_refunded_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Refunded']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Refunded, $verification->outcome);
        $this->assertSame('provider_refunded', $verification->reason);
    }

    #[Test]
    public function verify_returns_refunded_for_a_partially_refunded_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Partially Refunded']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Refunded, $verification->outcome);
        $this->assertSame('provider_refunded', $verification->reason);
    }

    #[Test]
    public function verify_returns_failed_for_an_expired_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Expired']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('provider_failed', $verification->reason);
    }

    #[Test]
    public function verify_returns_failed_for_a_user_canceled_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'User canceled']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('provider_canceled', $verification->reason);
    }

    #[Test]
    public function verify_returns_pending_with_lookup_error_on_http_error(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/lookup/*' => Http::response('<html>Server Error</html>', 500),
        ]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('lookup_error', $verification->reason);
        $this->assertSame(
            ['error' => 'lookup_error', 'http_status' => 500],
            $verification->responsePayload['lookup']
        );
    }

    #[Test]
    public function verify_returns_pending_with_lookup_error_on_invalid_json(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/lookup/*' => Http::response('not-json', 200),
        ]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('lookup_error', $verification->reason);
        $this->assertSame(['error' => 'lookup_error'], $verification->responsePayload['lookup']);
    }

    #[Test]
    public function verify_returns_pending_with_lookup_error_when_status_is_missing(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => null]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('lookup_error', $verification->reason);
        $this->assertSame(['error' => 'lookup_error'], $verification->responsePayload['lookup']);
    }

    #[Test]
    public function verify_returns_pending_when_the_provider_is_unreachable(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/lookup/*' => Http::failedConnection(),
        ]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_unreachable', $verification->reason);
        $this->assertSame(['error' => 'provider_unreachable'], $verification->responsePayload['lookup']);
    }

    #[Test]
    public function verify_returns_pending_for_an_unknown_status(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Something new']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('unknown_status', $verification->reason);
        $this->assertSame('Something new', $verification->responsePayload['lookup']['status']);
    }

    #[Test]
    public function verify_returns_pending_lookup_error_when_completed_lookup_has_a_non_scalar_transaction_id(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['transaction_id' => ['unexpected' => true]]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('lookup_error', $verification->reason);
        $this->assertNull($verification->providerTransactionId);
        $this->assertSame(['unexpected' => true], $verification->responsePayload['lookup']['transaction_id']);
        $this->assertSame(['lookup', 'callback'], array_keys($verification->responsePayload));
    }

    #[Test]
    public function verify_returns_invalid_for_a_callback_pidx_mismatch_without_http(): void
    {
        $payment = $this->makeKhaltiPayment();

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => 'PIDX-SOMEONE-ELSE']);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('pidx_mismatch', $verification->reason);
        $this->assertSame([], $verification->responsePayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_when_the_callback_pidx_is_missing_without_http(): void
    {
        $payment = $this->makeKhaltiPayment();

        $verification = (new KhaltiGateway)->verify($payment, ['status' => 'Completed']);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('pidx_mismatch', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function verify_returns_invalid_when_the_payment_has_no_stored_pidx_without_http(): void
    {
        $payment = $this->makeKhaltiPayment([], ['provider_pidx' => null]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => 'PIDX-TEST-1']);

        $this->assertSame(PaymentOutcome::Invalid, $verification->outcome);
        $this->assertSame('pidx_mismatch', $verification->reason);
        Http::assertNothingSent();
    }

    #[Test]
    public function invalid_callback_logs_a_warning_without_leaking_the_secret(): void
    {
        Log::spy();

        $payment = $this->makeKhaltiPayment();

        (new KhaltiGateway)->verify($payment, [
            'pidx' => 'PIDX-SOMEONE-ELSE',
            'evil' => 'do-not-log',
        ]);

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) use ($payment): bool {
            $encodedContext = (string) json_encode($context);

            return $message === 'khalti.callback_invalid'
                && $context['payment_id'] === $payment->getKey()
                && $context['provider'] === 'khalti'
                && $context['reason'] === 'pidx_mismatch'
                && $context['callback_keys'] === ['pidx', 'evil']
                && ! str_contains($encodedContext, 'do-not-log')
                && ! str_contains($encodedContext, 'test-khalti-secret');
        });
    }

    #[Test]
    public function verify_returns_needs_review_for_amount_mismatch_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['total_amount' => 1]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
        $this->assertSame(1, $verification->responsePayload['lookup']['total_amount']);
        Http::assertSentCount(1);
    }

    #[Test]
    public function verify_returns_needs_review_for_a_decimal_string_total_amount_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['total_amount' => '29000000.99']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
        $this->assertSame('29000000.99', $verification->responsePayload['lookup']['total_amount']);
    }

    #[Test]
    public function verify_returns_needs_review_for_malformed_string_total_amounts_on_a_completed_lookup(): void
    {
        foreach (['abc', '29000000abc', ' 29000000', '29000000 '] as $totalAmount) {
            $payment = $this->makeKhaltiPayment();
            $this->fakeKhaltiLookup($payment, ['total_amount' => $totalAmount]);

            $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

            $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome, "total_amount: {$totalAmount}");
            $this->assertSame('amount_mismatch', $verification->reason, "total_amount: {$totalAmount}");
        }
    }

    #[Test]
    public function verify_returns_needs_review_for_a_fractional_float_total_amount_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['total_amount' => 29000001.5]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
        $this->assertSame(29000001.5, $verification->responsePayload['lookup']['total_amount']);
    }

    #[Test]
    public function verify_returns_needs_review_for_a_whole_float_total_amount_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/lookup/*' => Http::response(sprintf(
                '{"pidx":%s,"total_amount":29000000.0,"status":"Completed","transaction_id":"KHALTI-TXN-1"}',
                (string) json_encode((string) $payment->provider_pidx)
            ), 200),
        ]);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
        $this->assertSame(29000000.0, $verification->responsePayload['lookup']['total_amount']);
    }

    #[Test]
    public function verify_returns_needs_review_for_pidx_mismatch_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['pidx' => 'PIDX-OTHER']);

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('pidx_mismatch', $verification->reason);
        $this->assertSame('PIDX-OTHER', $verification->responsePayload['lookup']['pidx']);
    }

    #[Test]
    public function verify_returns_needs_review_for_callback_order_id_mismatch_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'purchase_order_id' => 'someone-elses-order',
        ]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('order_id_mismatch', $verification->reason);
        $this->assertSame('someone-elses-order', $verification->responsePayload['callback']['purchase_order_id']);
        $this->assertSame('Completed', $verification->responsePayload['lookup']['status']);
    }

    #[Test]
    public function verify_returns_needs_review_for_an_empty_callback_order_id_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'purchase_order_id' => '',
        ]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('order_id_mismatch', $verification->reason);
        $this->assertSame('KHALTI-TXN-1', $verification->providerTransactionId);
        $this->assertSame(['lookup', 'callback'], array_keys($verification->responsePayload));
        $this->assertSame('Completed', $verification->responsePayload['lookup']['status']);
    }

    #[Test]
    public function verify_returns_needs_review_for_a_non_scalar_callback_order_id_on_a_completed_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'purchase_order_id' => ['x'],
        ]);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('order_id_mismatch', $verification->reason);
        $this->assertSame('KHALTI-TXN-1', $verification->providerTransactionId);
        $this->assertSame(['lookup', 'callback'], array_keys($verification->responsePayload));
        $this->assertSame('Completed', $verification->responsePayload['lookup']['status']);
    }

    #[Test]
    public function verify_ignores_callback_order_id_when_the_lookup_is_not_completed(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'purchase_order_id' => 'someone-elses-order',
        ]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_pending', $verification->reason);
    }

    #[Test]
    public function verify_stores_only_the_sanitized_callback_subset(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->verify($payment, [
            'pidx' => (string) $payment->provider_pidx,
            'status' => 'Completed',
            'transaction_id' => 'KHALTI-TXN-1',
            'amount' => '290000.00',
            'total_amount' => 29000000,
            'mobile' => '9800000000',
            'evil' => 'do-not-store',
            'nested' => ['do-not-store'],
        ]);

        $this->assertSame([
            'pidx' => (string) $payment->provider_pidx,
            'status' => 'Completed',
            'transaction_id' => 'KHALTI-TXN-1',
            'amount' => '290000.00',
            'total_amount' => 29000000,
            'mobile' => '9800000000',
        ], $verification->responsePayload['callback']);
        $this->assertSame(['lookup', 'callback'], array_keys($verification->responsePayload));
        $this->assertStringNotContainsString('do-not-store', (string) json_encode($verification->responsePayload));
        $this->assertStringNotContainsString('test-khalti-secret', (string) json_encode($verification->responsePayload));
    }

    #[Test]
    public function verify_returns_pending_when_the_gateway_is_unconfigured_without_http(): void
    {
        Config::set('services.khalti.secret_key', '');

        $payment = $this->makeKhaltiPayment();

        $verification = (new KhaltiGateway)->verify($payment, ['pidx' => (string) $payment->provider_pidx]);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('gateway_unconfigured', $verification->reason);
        $this->assertSame([], $verification->responsePayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function reconcile_returns_pending_with_a_missing_pidx_marker_without_http(): void
    {
        $payment = $this->makeKhaltiPayment([], ['provider_pidx' => null]);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('missing_pidx', $verification->reason);
        $this->assertSame(['lookup' => ['error' => 'missing_pidx']], $verification->responsePayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function reconcile_returns_succeeded_for_a_completed_matching_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Succeeded, $verification->outcome);
        $this->assertSame('KHALTI-TXN-1', $verification->providerTransactionId);
        $this->assertNull($verification->reason);
        $this->assertSame('Completed', $verification->responsePayload['lookup']['status']);
        $this->assertArrayNotHasKey('callback', $verification->responsePayload);
        Http::assertSentCount(1);
    }

    #[Test]
    public function reconcile_returns_needs_review_for_an_amount_mismatch(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['total_amount' => 29000001]);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('amount_mismatch', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_needs_review_for_a_pidx_mismatch(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['pidx' => 'PIDX-OTHER']);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::NeedsReview, $verification->outcome);
        $this->assertSame('pidx_mismatch', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_pending_for_a_pending_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Pending']);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('provider_pending', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_refunded_for_a_refunded_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Refunded']);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Refunded, $verification->outcome);
        $this->assertSame('provider_refunded', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_failed_for_an_expired_lookup(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Expired']);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Failed, $verification->outcome);
        $this->assertSame('provider_failed', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_pending_for_an_unknown_status(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['status' => 'Something new']);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('unknown_status', $verification->reason);
    }

    #[Test]
    public function reconcile_returns_pending_on_http_error(): void
    {
        $payment = $this->makeKhaltiPayment();
        Http::fake([
            '*/epayment/lookup/*' => Http::response('not-json', 502),
        ]);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('lookup_error', $verification->reason);
        $this->assertSame(
            ['lookup' => ['error' => 'lookup_error', 'http_status' => 502]],
            $verification->responsePayload
        );
    }

    #[Test]
    public function reconcile_returns_pending_lookup_error_when_completed_lookup_has_a_non_scalar_transaction_id(): void
    {
        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment, ['transaction_id' => ['unexpected' => true]]);

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('lookup_error', $verification->reason);
        $this->assertNull($verification->providerTransactionId);
        $this->assertSame(['unexpected' => true], $verification->responsePayload['lookup']['transaction_id']);
        $this->assertArrayNotHasKey('callback', $verification->responsePayload);
    }

    #[Test]
    public function reconcile_returns_pending_when_the_gateway_is_unconfigured_without_http(): void
    {
        Config::set('services.khalti.secret_key', '');

        $payment = $this->makeKhaltiPayment();

        $verification = (new KhaltiGateway)->reconcile($payment);

        $this->assertSame(PaymentOutcome::Pending, $verification->outcome);
        $this->assertSame('gateway_unconfigured', $verification->reason);
        $this->assertSame([], $verification->responsePayload);
        Http::assertNothingSent();
    }

    #[Test]
    public function reconcile_uses_the_configured_base_url_at_call_time(): void
    {
        Config::set('services.khalti.base_url', 'https://sandbox.khalti.test/');

        $payment = $this->makeKhaltiPayment();
        $this->fakeKhaltiLookup($payment);

        (new KhaltiGateway)->reconcile($payment);

        Http::assertSent(fn (Request $request): bool => str_starts_with(
            $request->url(),
            'https://sandbox.khalti.test/epayment/lookup/'
        ));
    }

    #[Test]
    public function manager_resolves_the_esewa_gateway(): void
    {
        $gateway = (new PaymentGatewayManager)->for(PaymentProvider::Esewa);

        $this->assertInstanceOf(EsewaGateway::class, $gateway);
        $this->assertSame(PaymentProvider::Esewa, $gateway->provider());
    }

    #[Test]
    public function manager_resolves_the_khalti_gateway(): void
    {
        $gateway = (new PaymentGatewayManager)->for(PaymentProvider::Khalti);

        $this->assertInstanceOf(KhaltiGateway::class, $gateway);
        $this->assertSame(PaymentProvider::Khalti, $gateway->provider());
    }

    #[Test]
    public function manager_returns_a_fresh_gateway_instance_on_each_call(): void
    {
        $manager = new PaymentGatewayManager;

        $this->assertNotSame(
            $manager->for(PaymentProvider::Khalti),
            $manager->for(PaymentProvider::Khalti)
        );
    }

    /**
     * @param  array<string, mixed>  $bookingOverrides
     * @param  array<string, mixed>  $paymentOverrides
     */
    private function makeKhaltiPayment(array $bookingOverrides = [], array $paymentOverrides = []): Payment
    {
        $booking = $this->makePendingBooking($bookingOverrides);

        return $this->makeAttempt($booking, PaymentProvider::Khalti, $paymentOverrides);
    }
}
