<?php

namespace Tests\Feature\Payments;

use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\Amount;
use App\Payments\EsewaSignature;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Feature\Admin\InteractsWithAdminFixtures;
use Tests\Feature\BookingFixtures;

trait InteractsWithPaymentFixtures
{
    use BookingFixtures;
    use InteractsWithAdminFixtures;

    /**
     * @param  array<string, mixed>  $bookingOverrides
     */
    protected function makePendingBooking(array $bookingOverrides = [], ?Banquet $banquet = null): Booking
    {
        $banquet ??= $this->makeBookableBanquet();
        $package = $this->makeBookingPackage($banquet);

        // PendingPayment holds a slot, so makeBooking() also creates the slot row.
        return $this->makeBooking($banquet, array_merge([
            'package_id' => $package->getKey(),
            'package_name' => $package->name,
            'status' => BookingStatus::PendingPayment,
            'expires_at' => now()->addMinutes(30),
            'total_amount' => '290000.00',
            'event_date' => now()->addDays(10)->toDateString(),
            'customer_email' => 'sita@example.test',
        ], $bookingOverrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeAttempt(Booking $booking, PaymentProvider $provider, array $overrides = []): Payment
    {
        $banquet = $booking->banquet ?? Banquet::query()->findOrFail($booking->banquet_id);

        return $this->makePayment($banquet, $booking, array_merge([
            'provider' => $provider,
            'amount' => $booking->total_amount,
            'status' => PaymentStatus::Initiated,
            'provider_pidx' => $provider === PaymentProvider::Khalti
                ? 'PIDX-'.Str::upper(Str::random(8))
                : null,
            'transaction_uuid' => (string) Str::uuid(),
            'request_payload' => null,
            'response_payload' => null,
            'paid_at' => null,
        ], $overrides));
    }

    /**
     * Build a base64-encoded, signed eSewa callback payload. Overrides are applied
     * before signing so tests can build validly-signed mismatched payloads.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function esewaCallbackData(Payment $payment, array $overrides = []): string
    {
        $payload = array_merge([
            'transaction_code' => '0AWYOZ',
            'status' => 'COMPLETE',
            'total_amount' => (string) $payment->amount,
            'transaction_uuid' => (string) $payment->transaction_uuid,
            'product_code' => (string) config('services.esewa.product_code'),
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
        ], $overrides);

        $names = array_filter(array_map(
            'trim',
            explode(',', (string) ($payload['signed_field_names'] ?? ''))
        ));

        $signedFields = [];

        foreach ($names as $name) {
            $signedFields[$name] = $payload[$name] ?? '';
        }

        $payload['signature'] = EsewaSignature::sign(
            $signedFields,
            (string) config('services.esewa.secret_key')
        );

        return base64_encode(json_encode($payload));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function fakeEsewaStatus(Payment $payment, array $overrides = [], int $httpStatus = 200): void
    {
        $productCode = $payment->request_payload['product_code'] ?? config('services.esewa.product_code');

        Http::fake([
            '*/api/epay/transaction/status*' => Http::response(array_merge([
                'product_code' => $productCode,
                'transaction_uuid' => (string) $payment->transaction_uuid,
                'total_amount' => (string) $payment->amount,
                'status' => 'COMPLETE',
                'ref_id' => 'REF-1',
            ], $overrides), $httpStatus),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function fakeKhaltiLookup(Payment $payment, array $overrides = [], int $httpStatus = 200): void
    {
        Http::fake([
            '*/epayment/lookup/*' => Http::response(array_merge([
                'pidx' => $payment->provider_pidx,
                'total_amount' => Amount::toPaisa((string) $payment->amount),
                'status' => 'Completed',
                'transaction_id' => 'KHALTI-TXN-1',
            ], $overrides), $httpStatus),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function fakeKhaltiInitiate(array $payload = [], int $httpStatus = 200): void
    {
        Http::fake([
            '*/epayment/initiate/*' => Http::response(array_merge([
                'pidx' => 'PIDX-TEST-1',
                'payment_url' => 'https://test.khalti.example/pay/PIDX-TEST-1',
                'expires_at' => now()->addMinutes(30)->toIso8601String(),
                'expires_in' => 1800,
            ], $payload), $httpStatus),
        ]);
    }
}
