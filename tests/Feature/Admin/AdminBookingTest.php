<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function banquet_admin_sees_only_their_own_venues_bookings(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $ownBooking = $this->makeBooking($ownBanquet);
        $otherBooking = $this->makeBooking($otherBanquet);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('admin.bookings.index'));

        $response->assertOk();
        $response->assertSee($ownBooking->booking_code);
        $response->assertDontSee($otherBooking->booking_code);
    }

    #[Test]
    public function banquet_admin_cannot_view_another_venues_booking(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherBooking = $this->makeBooking($otherBanquet);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $otherBooking))
            ->assertForbidden();
    }

    #[Test]
    public function booking_detail_page_renders_details_payments_and_actions(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, [
            'status' => BookingStatus::PendingApproval,
            'customer_name' => 'Anish Shrestha',
        ]);
        $payment = $this->makePayment($banquet, $booking, [
            'transaction_uuid' => 'DETAIL-TXN-777',
        ]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->get(route('admin.bookings.show', $booking));

        $response->assertOk();
        $response->assertSee($booking->booking_code);
        $response->assertSee('Anish Shrestha');
        $response->assertSee('Gold Package');
        $response->assertSee('DETAIL-TXN-777');
        $response->assertSee('Approve');
        $this->assertNotNull($payment);
    }

    #[Test]
    public function banquet_admin_can_approve_a_pending_booking(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, ['status' => BookingStatus::PendingApproval]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->post(route('admin.bookings.approve', $booking));

        $response->assertRedirect();
        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertNotNull($booking->confirmed_at);
        $this->assertDatabaseHas('booking_slots', ['booking_id' => $booking->getKey()]);
    }

    #[Test]
    public function approving_an_already_confirmed_booking_keeps_its_status(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, ['status' => BookingStatus::Confirmed]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->post(route('admin.bookings.approve', $booking));

        $response->assertSessionHas('error');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    #[Test]
    public function banquet_admin_can_reject_a_pending_booking_and_release_its_slot(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, ['status' => BookingStatus::PendingApproval]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->post(route('admin.bookings.reject', $booking));

        $response->assertRedirect();
        $booking->refresh();
        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertNotNull($booking->cancelled_at);
        $this->assertDatabaseMissing('booking_slots', ['booking_id' => $booking->getKey()]);
    }

    #[Test]
    public function banquet_admin_can_cancel_a_confirmed_booking_with_a_reason_and_release_its_slot(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, ['status' => BookingStatus::Confirmed]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $booking), [
                'reason' => 'Guest rescheduled the wedding',
            ]);

        $response->assertRedirect();
        $booking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertNotNull($booking->cancelled_at);
        $this->assertStringContainsString('Cancelled: Guest rescheduled the wedding', $booking->notes);
        $this->assertDatabaseMissing('booking_slots', ['booking_id' => $booking->getKey()]);
    }

    #[Test]
    public function cancelling_a_booking_requires_a_reason(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, ['status' => BookingStatus::Confirmed]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $booking), ['reason' => '']);

        $response->assertSessionHasErrors('reason');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertDatabaseHas('booking_slots', ['booking_id' => $booking->getKey()]);
    }

    #[Test]
    public function banquet_admin_can_update_internal_notes(): void
    {
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->patch(route('admin.bookings.notes.update', $booking), [
                'notes' => 'VIP guest, call before event.',
            ]);

        $response->assertRedirect();
        $this->assertSame('VIP guest, call before event.', $booking->fresh()->notes);
    }

    #[Test]
    public function banquet_admin_cannot_approve_or_reject_another_venues_booking(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherBooking = $this->makeBooking($otherBanquet, ['status' => BookingStatus::PendingApproval]);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->post(route('admin.bookings.approve', $otherBooking))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.bookings.reject', $otherBooking))
            ->assertForbidden();

        $this->assertSame(BookingStatus::PendingApproval, $otherBooking->fresh()->status);
        $this->assertDatabaseHas('booking_slots', ['booking_id' => $otherBooking->getKey()]);
    }

    #[Test]
    public function banquet_admin_cannot_cancel_or_update_notes_for_another_venues_booking(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherBooking = $this->makeBooking($otherBanquet, ['status' => BookingStatus::Confirmed]);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $otherBooking), ['reason' => 'Not mine'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->patch(route('admin.bookings.notes.update', $otherBooking), ['notes' => 'Hijacked notes'])
            ->assertForbidden();

        $this->assertSame(BookingStatus::Confirmed, $otherBooking->fresh()->status);
        $this->assertNull($otherBooking->fresh()->notes);
    }

    #[Test]
    public function super_admin_can_approve_any_venues_booking(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $booking = $this->makeBooking($banquet, ['status' => BookingStatus::PendingApproval]);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.bookings.approve', $booking));

        $response->assertRedirect();
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }
}
