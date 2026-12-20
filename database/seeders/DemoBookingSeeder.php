<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Package;
use App\Models\Payment;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoBookingSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $definitions = [
                [
                    'booking_code' => 'TB-DEMO-001',
                    'banquet_slug' => 'everest-banquet',
                    'package_slug' => 'wedding-celebration',
                    'customer_name' => 'Demo Customer One',
                    'customer_phone' => '+977-9800000001',
                    'customer_email' => 'demo.one@thebanquet.test',
                    'event_date' => '2027-02-14',
                    'time_slot' => TimeSlot::Day,
                    'guest_count' => 300,
                    'status' => BookingStatus::Confirmed,
                    'payment' => [
                        'provider' => PaymentProvider::Esewa,
                        'status' => PaymentStatus::Success,
                        'transaction_uuid' => 'DEMO-ESEWA-001',
                        'provider_transaction_id' => 'ESW-DEMO-001',
                        'provider_pidx' => null,
                        'paid_at' => now(),
                        'request_payload' => ['product_code' => 'EPAYTEST'],
                        'response_payload' => ['status' => 'COMPLETE', 'transaction_code' => 'ESW-DEMO-001'],
                    ],
                ],
                [
                    'booking_code' => 'TB-DEMO-002',
                    'banquet_slug' => 'godawari-village-resort',
                    'package_slug' => 'party-package',
                    'customer_name' => 'Demo Customer Two',
                    'customer_phone' => '+977-9800000002',
                    'customer_email' => 'demo.two@thebanquet.test',
                    'event_date' => '2027-03-20',
                    'time_slot' => TimeSlot::Evening,
                    'guest_count' => 200,
                    'status' => BookingStatus::PendingPayment,
                    'payment' => [
                        'provider' => PaymentProvider::Khalti,
                        'status' => PaymentStatus::Pending,
                        'transaction_uuid' => 'DEMO-KHALTI-001',
                        'provider_transaction_id' => null,
                        'provider_pidx' => 'PIDX-DEMO-001',
                        'paid_at' => null,
                        'request_payload' => ['amount' => 55000000, 'purchase_order_id' => 'DEMO-KHALTI-001'],
                        'response_payload' => ['pidx' => 'PIDX-DEMO-001', 'status' => 'Pending'],
                    ],
                ],
                [
                    'booking_code' => 'TB-DEMO-003',
                    'banquet_slug' => 'legacy-farms-events',
                    'package_slug' => 'corporate-package',
                    'customer_name' => 'Demo Customer Three',
                    'customer_phone' => '+977-9800000003',
                    'customer_email' => 'demo.three@thebanquet.test',
                    'event_date' => '2027-04-10',
                    'time_slot' => TimeSlot::Day,
                    'guest_count' => 150,
                    'status' => BookingStatus::Rejected,
                    'payment' => [
                        'provider' => PaymentProvider::Esewa,
                        'status' => PaymentStatus::Failed,
                        'transaction_uuid' => 'DEMO-ESEWA-002',
                        'provider_transaction_id' => null,
                        'provider_pidx' => null,
                        'paid_at' => null,
                        'request_payload' => ['product_code' => 'EPAYTEST'],
                        'response_payload' => ['status' => 'FAILED'],
                    ],
                ],
            ];

            foreach ($definitions as $definition) {
                $banquet = Banquet::query()->where('slug', $definition['banquet_slug'])->firstOrFail();
                $package = Package::query()
                    ->where('banquet_id', $banquet->getKey())
                    ->where('slug', $definition['package_slug'])
                    ->firstOrFail();

                $hallCharge = $package->includes_hall
                    ? BigDecimal::zero()
                    : BigDecimal::of($banquet->hall_charge);

                $subtotal = BigDecimal::of($package->price_per_plate)
                    ->multipliedBy($definition['guest_count'])
                    ->toScale(2, RoundingMode::HALF_UP);

                $total = $subtotal
                    ->plus($hallCharge)
                    ->toScale(2, RoundingMode::HALF_UP);

                $status = $definition['status'];
                $booking = Booking::query()->updateOrCreate(
                    ['booking_code' => $definition['booking_code']],
                    [
                        'banquet_id' => $banquet->getKey(),
                        'package_id' => $package->getKey(),
                        'package_name' => $package->name,
                        'customer_name' => $definition['customer_name'],
                        'customer_phone' => $definition['customer_phone'],
                        'customer_email' => $definition['customer_email'],
                        'event_date' => $definition['event_date'],
                        'time_slot' => $definition['time_slot'],
                        'guest_count' => $definition['guest_count'],
                        'package_rate' => $package->price_per_plate,
                        'hall_charge' => (string) $hallCharge,
                        'total_amount' => (string) $total,
                        'status' => $status,
                        'notes' => 'Demo booking seeded for Phase 1.',
                        'expires_at' => $status === BookingStatus::PendingPayment ? now()->addMinutes(30) : null,
                        'confirmed_at' => $status === BookingStatus::Confirmed ? now() : null,
                        'cancelled_at' => $status === BookingStatus::Rejected ? now() : null,
                    ],
                );

                BookingSlot::query()->where('booking_id', $booking->getKey())->delete();

                if ($status->holdsSlot()) {
                    foreach (SlotOption::from($definition['time_slot']->value)->slots() as $slot) {
                        BookingSlot::query()->create([
                            'banquet_id' => $banquet->getKey(),
                            'booking_id' => $booking->getKey(),
                            'event_date' => $definition['event_date'],
                            'time_slot' => $slot,
                        ]);
                    }
                }

                $payment = $definition['payment'];

                Payment::query()->updateOrCreate(
                    ['transaction_uuid' => $payment['transaction_uuid']],
                    [
                        'banquet_id' => $banquet->getKey(),
                        'booking_id' => $booking->getKey(),
                        'provider' => $payment['provider'],
                        'amount' => (string) $total,
                        'currency' => 'NPR',
                        'status' => $payment['status'],
                        'provider_transaction_id' => $payment['provider_transaction_id'],
                        'provider_pidx' => $payment['provider_pidx'],
                        'request_payload' => $payment['request_payload'],
                        'response_payload' => $payment['response_payload'],
                        'paid_at' => $payment['paid_at'],
                    ],
                );
            }
        });
    }
}
