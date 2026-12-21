<?php

namespace Tests\Feature\Admin;

use App\Enums\BanquetStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function guests_are_redirected_to_login_from_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    #[Test]
    public function guests_are_redirected_to_login_from_admin_pages(): void
    {
        $this->get(route('admin.bookings.index'))->assertRedirect(route('login'));
        $this->get(route('admin.banquets.index'))->assertRedirect(route('login'));
        $this->get(route('admin.payments.index'))->assertRedirect(route('login'));
    }

    #[Test]
    public function super_admin_dashboard_shows_pending_venue_approvals(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $pending = $this->makeBanquet([
            'name' => 'Pending Palace',
            'status' => BanquetStatus::Pending,
        ]);

        $response = $this->actingAs($superAdmin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Venue approvals');
        $response->assertSee('Pending Palace');
        $this->assertNotNull($pending);
    }

    #[Test]
    public function banquet_admin_dashboard_shows_only_their_own_venue(): void
    {
        $ownBanquet = $this->makeBanquet([
            'name' => 'Owner Hall',
            'status' => BanquetStatus::Approved,
        ]);
        $otherBanquet = $this->makeBanquet([
            'name' => 'Rival Hall',
            'status' => BanquetStatus::Approved,
        ]);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Owner Hall');
        $response->assertDontSee('Rival Hall');
        $this->assertNotNull($otherBanquet);
    }

    #[Test]
    public function banquet_admin_without_a_venue_sees_a_friendly_message(): void
    {
        $admin = $this->makeBanquetAdmin($this->makeBanquet());
        $admin->update(['banquet_id' => null]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('No venue linked yet');
    }

    #[Test]
    public function super_admin_dashboard_shows_a_site_qr_share_card(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Share The Banquet');
        $response->assertSee('QR code for the public site');
        $response->assertSee('<svg', false);
        $response->assertSee('aria-label="QR code for the public site"', false);
        $response->assertSee(route('home'));
    }

    #[Test]
    public function banquet_admin_dashboard_does_not_show_the_site_qr_share_card(): void
    {
        $admin = $this->makeBanquetAdmin($this->makeBanquet([
            'status' => BanquetStatus::Approved,
        ]));

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Share The Banquet');
        $response->assertDontSee('QR code for the public site');
    }

    #[Test]
    public function banquet_admin_cannot_access_site_settings(): void
    {
        $admin = $this->makeBanquetAdmin($this->makeBanquet());

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), ['site_name' => 'Hijacked'])
            ->assertForbidden();
    }

    #[Test]
    public function banquet_admin_cannot_access_admin_accounts(): void
    {
        $admin = $this->makeBanquetAdmin($this->makeBanquet());

        $this->actingAs($admin)
            ->get(route('admin.admins.index'))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.admins.store'), [
                'name' => 'New Admin',
                'email' => 'new@example.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'banquet_id' => $admin->banquet_id,
            ])
            ->assertForbidden();
    }
}
