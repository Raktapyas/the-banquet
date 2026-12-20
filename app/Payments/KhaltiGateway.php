<?php

namespace App\Payments;

use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

final class KhaltiGateway implements PaymentGateway
{
    private const DEFAULT_BASE_URL = 'https://dev.khalti.com/api/v2';

    /**
     * Callback keys that are safe to keep for audit; everything else is dropped.
     *
     * @var list<string>
     */
    private const CALLBACK_KEYS = [
        'pidx',
        'status',
        'transaction_id',
        'tidx',
        'amount',
        'total_amount',
        'purchase_order_id',
        'purchase_order_name',
        'mobile',
    ];

    public function provider(): PaymentProvider
    {
        return PaymentProvider::Khalti;
    }

    public function isConfigured(): bool
    {
        return $this->secretKey() !== '';
    }

    public function start(Payment $payment): PaymentStart
    {
        try {
            $amount = Amount::toPaisa((string) $payment->amount);
        } catch (InvalidArgumentException) {
            return PaymentStart::failed('invalid_amount', [], $this->safePayload($payment) ?? []);
        }

        $payload = $this->safePayload($payment, $amount);

        if (! $this->isConfigured()) {
            return PaymentStart::failed('gateway_unconfigured', [], $payload ?? []);
        }

        if ($payload === null) {
            return PaymentStart::failed('initiate_failed', ['error' => 'payload_build_failed']);
        }

        try {
            $response = $this->request()->post($this->baseUrl().'/epayment/initiate/', $payload);
        } catch (Throwable) {
            return PaymentStart::failed('initiate_unreachable', ['error' => 'unreachable'], $payload);
        }

        $data = $response->json();
        $pidx = is_array($data) ? ($data['pidx'] ?? null) : null;
        $paymentUrl = is_array($data) ? ($data['payment_url'] ?? null) : null;

        if ($response->successful()
            && is_string($pidx) && trim($pidx) !== ''
            && is_string($paymentUrl) && trim($paymentUrl) !== '') {
            return PaymentStart::redirect($paymentUrl, $pidx, $data, $payload);
        }

        return PaymentStart::failed('initiate_failed', array_merge(
            ['error' => 'initiate_failed', 'http_status' => $response->status()],
            is_array($data) ? ['response' => $data] : []
        ), $payload);
    }

    public function verify(Payment $payment, array $callback): PaymentVerification
    {
        if (! $this->isConfigured()) {
            return $this->pending('gateway_unconfigured');
        }

        $storedPidx = (string) ($payment->provider_pidx ?? '');
        $callbackPidx = $callback['pidx'] ?? null;

        if (trim($storedPidx) === ''
            || ! is_string($callbackPidx)
            || trim($callbackPidx) === ''
            || ! hash_equals($storedPidx, $callbackPidx)) {
            Log::warning('khalti.callback_invalid', [
                'payment_id' => $payment->getKey(),
                'provider' => PaymentProvider::Khalti->value,
                'reason' => 'pidx_mismatch',
                'callback_keys' => array_keys($callback),
            ]);

            return new PaymentVerification(PaymentOutcome::Invalid, [], null, 'pidx_mismatch');
        }

        $lookup = $this->performLookup($payment);
        $lookupData = $lookup->responsePayload['lookup'] ?? [];
        $payload = [
            'lookup' => $lookupData,
            'callback' => $this->sanitizedCallback($callback),
        ];

        $lookupStatus = is_array($lookupData) ? ($lookupData['status'] ?? null) : null;

        if (is_string($lookupStatus) && trim($lookupStatus) === 'Completed') {
            if (array_key_exists('purchase_order_id', $callback)
                && $callback['purchase_order_id'] !== (string) $payment->transaction_uuid) {
                return new PaymentVerification(
                    PaymentOutcome::NeedsReview,
                    $payload,
                    $lookup->providerTransactionId,
                    'order_id_mismatch'
                );
            }
        }

        return new PaymentVerification(
            $lookup->outcome,
            $payload,
            $lookup->providerTransactionId,
            $lookup->reason
        );
    }

    public function reconcile(Payment $payment): PaymentVerification
    {
        if (! $this->isConfigured()) {
            return $this->pending('gateway_unconfigured');
        }

        $pidx = (string) ($payment->provider_pidx ?? '');

        if (trim($pidx) === '') {
            return new PaymentVerification(
                PaymentOutcome::Pending,
                ['lookup' => ['error' => 'missing_pidx']],
                null,
                'missing_pidx'
            );
        }

        return $this->performLookup($payment);
    }

    private function performLookup(Payment $payment): PaymentVerification
    {
        try {
            $response = $this->request()->post($this->baseUrl().'/epayment/lookup/', [
                'pidx' => (string) $payment->provider_pidx,
            ]);
        } catch (Throwable) {
            return $this->pendingLookup('provider_unreachable', ['error' => 'provider_unreachable']);
        }

        if (! $response->successful()) {
            return $this->pendingLookup('lookup_error', [
                'error' => 'lookup_error',
                'http_status' => $response->status(),
            ]);
        }

        $data = $response->json();

        if (! is_array($data)) {
            return $this->pendingLookup('lookup_error', ['error' => 'lookup_error']);
        }

        $status = $data['status'] ?? null;

        if (! is_string($status) || trim($status) === '') {
            return $this->pendingLookup('lookup_error', ['error' => 'lookup_error']);
        }

        try {
            return $this->mapStatus($payment, trim($status), $data);
        } catch (Throwable $exception) {
            Log::warning('khalti.lookup_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => PaymentProvider::Khalti->value,
                'error' => $exception->getMessage(),
            ]);

            return $this->pendingLookup('lookup_error', ['error' => 'lookup_error']);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mapStatus(Payment $payment, string $status, array $data): PaymentVerification
    {
        $payload = ['lookup' => $data];

        return match ($status) {
            'Completed' => $this->completed($payment, $data, $payload),
            'Pending', 'Initiated' => $this->pending('provider_pending', $payload),
            'Refunded', 'Partially Refunded' => new PaymentVerification(
                PaymentOutcome::Refunded,
                $payload,
                null,
                'provider_refunded'
            ),
            'Expired' => new PaymentVerification(
                PaymentOutcome::Failed,
                $payload,
                null,
                'provider_failed'
            ),
            'User canceled' => new PaymentVerification(
                PaymentOutcome::Failed,
                $payload,
                null,
                'provider_canceled'
            ),
            default => $this->pending('unknown_status', $payload),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     */
    private function completed(Payment $payment, array $data, array $payload): PaymentVerification
    {
        try {
            $expected = Amount::toPaisa((string) $payment->amount);
        } catch (InvalidArgumentException) {
            return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, 'amount_mismatch');
        }

        $returnedAmount = $data['total_amount'] ?? null;
        $isIntegerPaisa = is_int($returnedAmount)
            || (is_string($returnedAmount) && $returnedAmount !== '' && ctype_digit($returnedAmount));

        if (! $isIntegerPaisa || (int) $returnedAmount !== $expected) {
            return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, 'amount_mismatch');
        }

        if (array_key_exists('pidx', $data)) {
            $returnedPidx = $data['pidx'];

            if (! is_string($returnedPidx) || ! hash_equals((string) $payment->provider_pidx, $returnedPidx)) {
                return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, 'pidx_mismatch');
            }
        }

        $transactionId = $data['transaction_id'] ?? null;

        if ($transactionId !== null && ! is_scalar($transactionId)) {
            return $this->pending('lookup_error', $payload);
        }

        $transactionId = is_scalar($transactionId) ? (string) $transactionId : '';

        return new PaymentVerification(
            PaymentOutcome::Succeeded,
            $payload,
            $transactionId !== '' ? $transactionId : null,
            null
        );
    }

    /**
     * @param  array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function sanitizedCallback(array $callback): array
    {
        $sanitized = [];

        foreach (self::CALLBACK_KEYS as $key) {
            if (array_key_exists($key, $callback) && is_scalar($callback[$key])) {
                $sanitized[$key] = $callback[$key];
            }
        }

        return $sanitized;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Payment $payment, ?int $amount): array
    {
        $booking = $payment->booking;

        $payload = [
            'return_url' => route('payments.khalti.return'),
            'website_url' => (string) config('app.url'),
        ];

        if ($amount !== null) {
            $payload['amount'] = $amount;
        }

        $payload['purchase_order_id'] = (string) $payment->transaction_uuid;
        $payload['purchase_order_name'] = 'Booking '.($booking?->booking_code ?? $payment->transaction_uuid);

        $customerInfo = $this->customerInfo($booking);

        if ($customerInfo !== []) {
            $payload['customer_info'] = $customerInfo;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function safePayload(Payment $payment, ?int $amount = null): ?array
    {
        try {
            return $this->payload($payment, $amount);
        } catch (Throwable $exception) {
            Log::warning('khalti.start_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => PaymentProvider::Khalti->value,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array<string, string>
     */
    private function customerInfo(?Booking $booking): array
    {
        if ($booking === null) {
            return [];
        }

        $info = [];

        $attributes = [
            'name' => 'customer_name',
            'email' => 'customer_email',
            'phone' => 'customer_phone',
        ];

        foreach ($attributes as $key => $attribute) {
            $value = $booking->{$attribute};

            if (is_string($value) && trim($value) !== '') {
                $info[$key] = $value;
            }
        }

        return $info;
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders([
            'Authorization' => 'key '.$this->secretKey(),
            'Accept' => 'application/json',
        ])
            ->acceptJson()
            ->asJson()
            ->timeout(10);
    }

    private function baseUrl(): string
    {
        $base = config('services.khalti.base_url');

        return rtrim(is_string($base) && trim($base) !== '' ? $base : self::DEFAULT_BASE_URL, '/');
    }

    private function secretKey(): string
    {
        $secret = config('services.khalti.secret_key');

        return is_string($secret) ? trim($secret) : '';
    }

    /**
     * @param  array<string, mixed>  $responsePayload
     */
    private function pending(string $reason, array $responsePayload = []): PaymentVerification
    {
        return new PaymentVerification(PaymentOutcome::Pending, $responsePayload, null, $reason);
    }

    /**
     * @param  array<string, mixed>  $marker
     */
    private function pendingLookup(string $reason, array $marker): PaymentVerification
    {
        return $this->pending($reason, ['lookup' => $marker]);
    }
}
