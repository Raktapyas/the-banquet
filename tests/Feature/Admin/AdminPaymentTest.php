<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPaymentTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function banquet_admin_sees_only_their_own_venues_payments(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $ownBooking = $this->makeBooking($ownBanquet);
        $otherBooking = $this->makeBooking($otherBanquet);
        $ownPayment = $this->makePayment($ownBanquet, $ownBooking, [
            'transaction_uuid' => 'OWN-TXN-123',
        ]);
        $otherPayment = $this->makePayment($otherBanquet, $otherBooking, [
            'transaction_uuid' => 'OTHER-TXN-456',
        ]);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee('OWN-TXN-123');
        $response->assertDontSee('OTHER-TXN-456');
        $this->assertNotNull($ownPayment);
        $this->assertNotNull($otherPayment);
    }

    #[Test]
    public function banquet_admin_cannot_view_another_venues_payment(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherBooking = $this->makeBooking($otherBanquet);
        $otherPayment = $this->makePayment($otherBanquet, $otherBooking);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->get(route('admin.payments.show', $otherPayment))
            ->assertForbidden();
    }

    #[Test]
    public function super_admin_sees_payments_across_all_venues(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $firstBanquet = $this->makeBanquet();
        $secondBanquet = $this->makeBanquet();
        $firstPayment = $this->makePayment($firstBanquet, $this->makeBooking($firstBanquet), [
            'transaction_uuid' => 'FIRST-TXN-789',
        ]);
        $this->makePayment($secondBanquet, $this->makeBooking($secondBanquet), [
            'transaction_uuid' => 'SECOND-TXN-012',
        ]);

        $response = $this->actingAs($superAdmin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee('FIRST-TXN-789');
        $response->assertSee('SECOND-TXN-012');
        $this->assertNotNull($firstPayment);
    }

    #[Test]
    public function payment_index_shows_provider_amount_status_reference_and_booking(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet);
        $this->makePayment($banquet, $booking, [
            'provider' => PaymentProvider::Khalti,
            'amount' => 75000,
            'status' => PaymentStatus::Success,
            'transaction_uuid' => 'KHALTI-REF-555',
        ]);

        $response = $this->actingAs($superAdmin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee('Khalti');
        $response->assertSee('NPR 75,000');
        $response->assertSee('Success');
        $response->assertSee('KHALTI-REF-555');
        $response->assertSee($booking->booking_code);
    }

    #[Test]
    public function payment_detail_shows_the_stored_payloads(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet);
        $payment = $this->makePayment($banquet, $booking, [
            'request_payload' => ['amount' => '50000'],
            'response_payload' => ['status' => 'COMPLETE'],
        ]);

        $response = $this->actingAs($superAdmin)->get(route('admin.payments.show', $payment));

        $response->assertOk();
        $response->assertSee('COMPLETE');
        $response->assertSee($booking->booking_code);
    }
}
