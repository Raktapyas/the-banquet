<?php

namespace App\Payments;

use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

final class EsewaGateway implements PaymentGateway
{
    private const DEFAULT_BASE_URL = 'https://rc-epay.esewa.com.np';

    public function provider(): PaymentProvider
    {
        return PaymentProvider::Esewa;
    }

    public function isConfigured(): bool
    {
        return $this->productCode() !== '' && trim($this->secretKey()) !== '';
    }

    public function start(Payment $payment): PaymentStart
    {
        if (! $this->isConfigured()) {
            return PaymentStart::failed('gateway_unconfigured');
        }

        try {
            $total = (string) $payment->amount;
            Amount::normalize($total);

            $uuid = (string) $payment->transaction_uuid;
            $productCode = $this->productCode();

            $fields = [
                'amount' => $total,
                'tax_amount' => '0',
                'product_service_charge' => '0',
                'product_delivery_charge' => '0',
                'total_amount' => $total,
                'transaction_uuid' => $uuid,
                'product_code' => $productCode,
                'success_url' => route('payments.esewa.return', ['transaction_uuid' => $uuid]),
                'failure_url' => route('payments.esewa.return', ['transaction_uuid' => $uuid]),
                'signed_field_names' => 'total_amount,transaction_uuid,product_code',
                'signature' => EsewaSignature::sign([
                    'total_amount' => $total,
                    'transaction_uuid' => $uuid,
                    'product_code' => $productCode,
                ], $this->secretKey()),
            ];

            return PaymentStart::form($this->baseUrl().'/api/epay/main/v2/form', $fields);
        } catch (InvalidArgumentException) {
            return PaymentStart::failed('invalid_amount');
        } catch (Throwable $exception) {
            Log::warning('esewa.start_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => PaymentProvider::Esewa->value,
                'error' => $exception->getMessage(),
            ]);

            return PaymentStart::failed('initiate_failed');
        }
    }

    public function verify(Payment $payment, array $callback): PaymentVerification
    {
        if (! $this->isConfigured()) {
            return $this->pending('gateway_unconfigured');
        }

        if (! array_key_exists('data', $callback)) {
            return $this->reconcile($payment);
        }

        try {
            $payload = $this->decodePayload($callback['data'] ?? null);

            if ($payload === null) {
                return $this->invalid($payment, $callback, 'malformed_payload');
            }

            if (! $this->hasValidSignature($callback, $payload)) {
                return $this->invalid($payment, $callback, 'invalid_signature');
            }

            if (($payload['status'] ?? null) !== 'COMPLETE') {
                return new PaymentVerification(
                    PaymentOutcome::Failed,
                    $payload,
                    null,
                    'callback_not_complete'
                );
            }

            if (($reason = $this->callbackMismatch($payment, $payload)) !== null) {
                return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, $reason);
            }

            $status = $this->statusCheck($payment);

            return new PaymentVerification(
                $status->outcome,
                array_merge($payload, $status->responsePayload),
                $status->providerTransactionId,
                $status->reason,
            );
        } catch (Throwable $exception) {
            Log::warning('esewa.verify_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => PaymentProvider::Esewa->value,
                'error' => $exception->getMessage(),
            ]);

            return $this->pending('status_check_error', [
                'status_check' => ['error' => 'status_check_error'],
            ]);
        }
    }

    public function reconcile(Payment $payment): PaymentVerification
    {
        if (! $this->isConfigured()) {
            return $this->pending('gateway_unconfigured');
        }

        try {
            return $this->statusCheck($payment);
        } catch (Throwable $exception) {
            Log::warning('esewa.reconcile_failed', [
                'payment_id' => $payment->getKey(),
                'provider' => PaymentProvider::Esewa->value,
                'error' => $exception->getMessage(),
            ]);

            return $this->pending('status_check_error', [
                'status_check' => ['error' => 'status_check_error'],
            ]);
        }
    }

    private function statusCheck(Payment $payment): PaymentVerification
    {
        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->get($this->baseUrl().'/api/epay/transaction/status/', [
                    'product_code' => $this->expectedProductCode($payment),
                    'total_amount' => (string) $payment->amount,
                    'transaction_uuid' => (string) $payment->transaction_uuid,
                ]);
        } catch (Throwable) {
            return $this->pending('provider_unreachable', [
                'status_check' => ['error' => 'provider_unreachable'],
            ]);
        }

        if (! $response->successful()) {
            return $this->pending('status_check_error', [
                'status_check' => [
                    'http_status' => $response->status(),
                    'error' => 'status_check_error',
                ],
            ]);
        }

        $data = $response->json();

        if (! is_array($data)) {
            return $this->pending('status_check_error', [
                'status_check' => ['error' => 'status_check_error'],
            ]);
        }

        if (array_key_exists('error_message', $data)) {
            return $this->pending('status_check_error', ['status_check' => $data]);
        }

        $status = $data['status'] ?? null;

        if (! is_string($status) || trim($status) === '') {
            return $this->pending('unknown_status', ['status_check' => $data]);
        }

        return $this->mapStatus($payment, strtoupper(trim($status)), $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mapStatus(Payment $payment, string $status, array $data): PaymentVerification
    {
        $payload = ['status_check' => $data];

        return match ($status) {
            'COMPLETE' => $this->completeStatus($payment, $data),
            'PENDING', 'AMBIGUOUS' => $this->pending('provider_pending', $payload),
            'FULL_REFUND', 'PARTIAL_REFUND' => new PaymentVerification(
                PaymentOutcome::Refunded,
                $payload,
                null,
                'provider_refunded'
            ),
            'NOT_FOUND' => new PaymentVerification(
                PaymentOutcome::Failed,
                $payload,
                null,
                'provider_not_found'
            ),
            'CANCELED' => new PaymentVerification(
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
     */
    private function completeStatus(Payment $payment, array $data): PaymentVerification
    {
        $payload = ['status_check' => $data];

        if (($data['product_code'] ?? null) !== $this->expectedProductCode($payment)) {
            return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, 'product_code_mismatch');
        }

        if (($data['transaction_uuid'] ?? null) !== (string) $payment->transaction_uuid) {
            return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, 'transaction_uuid_mismatch');
        }

        if (! Amount::equals((string) $payment->amount, $data['total_amount'] ?? null)) {
            return new PaymentVerification(PaymentOutcome::NeedsReview, $payload, null, 'amount_mismatch');
        }

        return new PaymentVerification(
            PaymentOutcome::Succeeded,
            $payload,
            $this->providerTransactionId($payment, $data),
            null
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function providerTransactionId(Payment $payment, array $data): ?string
    {
        $candidates = [
            $data['ref_id'] ?? null,
            $data['transaction_code'] ?? null,
            $payment->provider_transaction_id,
        ];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return (string) $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodePayload(mixed $data): ?array
    {
        if (! is_string($data) || trim($data) === '') {
            return null;
        }

        $normalized = strtr($data, [' ' => '+', '-' => '+', '_' => '/']);
        $decoded = base64_decode($normalized, true);

        if ($decoded === false || $decoded === '') {
            return null;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload) ? $payload : null;
    }

    /**
     * @param  array<string, mixed>  $callback
     * @param  array<string, mixed>  $payload
     */
    private function hasValidSignature(array $callback, array $payload): bool
    {
        $names = $payload['signed_field_names'] ?? null;

        if (! is_string($names) || trim($names) === '') {
            return false;
        }

        $signature = $payload['signature'] ?? ($callback['signature'] ?? null);

        if (! is_string($signature) || $signature === '') {
            return false;
        }

        $signedFieldNames = array_values(array_filter(array_map('trim', explode(',', $names))));

        return EsewaSignature::verify(
            ['signature' => $signature] + $payload,
            $signedFieldNames,
            $this->secretKey()
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function callbackMismatch(Payment $payment, array $payload): ?string
    {
        if (($payload['transaction_uuid'] ?? null) !== (string) $payment->transaction_uuid) {
            return 'transaction_uuid_mismatch';
        }

        if (($payload['product_code'] ?? null) !== $this->expectedProductCode($payment)) {
            return 'product_code_mismatch';
        }

        if (! Amount::equals((string) $payment->amount, $payload['total_amount'] ?? null)) {
            return 'amount_mismatch';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $callback
     */
    private function invalid(Payment $payment, array $callback, string $reason): PaymentVerification
    {
        Log::warning('esewa.callback_invalid', [
            'payment_id' => $payment->getKey(),
            'provider' => PaymentProvider::Esewa->value,
            'reason' => $reason,
            'callback_keys' => array_keys($callback),
        ]);

        return new PaymentVerification(PaymentOutcome::Invalid, [], null, $reason);
    }

    /**
     * @param  array<string, mixed>  $responsePayload
     */
    private function pending(string $reason, array $responsePayload = []): PaymentVerification
    {
        return new PaymentVerification(PaymentOutcome::Pending, $responsePayload, null, $reason);
    }

    private function expectedProductCode(Payment $payment): string
    {
        $stored = ($payment->request_payload ?? [])['product_code'] ?? null;

        return is_string($stored) && trim($stored) !== '' ? $stored : $this->productCode();
    }

    private function baseUrl(): string
    {
        $base = config('services.esewa.base_url');

        return rtrim(is_string($base) && trim($base) !== '' ? $base : self::DEFAULT_BASE_URL, '/');
    }

    private function productCode(): string
    {
        $code = config('services.esewa.product_code');

        return is_string($code) ? trim($code) : '';
    }

    private function secretKey(): string
    {
        $secret = config('services.esewa.secret_key');

        return is_string($secret) ? $secret : '';
    }
}
