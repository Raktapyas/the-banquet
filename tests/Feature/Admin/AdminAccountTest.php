<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function super_admin_can_create_a_banquet_admin_for_an_unowned_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $response = $this->actingAs($superAdmin)->post(route('admin.admins.store'), [
            'name' => 'Venue Owner',
            'email' => 'owner@example.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'banquet_id' => $banquet->getKey(),
        ]);

        $response->assertRedirect(route('admin.admins.index'));
        $admin = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame(UserRole::BanquetAdmin, $admin->role);
        $this->assertSame($banquet->getKey(), $admin->banquet_id);
        $this->assertTrue(Hash::check('secret1234', $admin->password));
    }

    #[Test]
    public function creating_an_admin_for_an_already_owned_venue_fails_validation(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($superAdmin)->post(route('admin.admins.store'), [
            'name' => 'Second Owner',
            'email' => 'second@example.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'banquet_id' => $banquet->getKey(),
        ]);

        $response->assertSessionHasErrors('banquet_id');
        $this->assertDatabaseMissing('users', ['email' => 'second@example.test']);
    }

    #[Test]
    public function super_admin_can_update_an_admin_without_changing_the_password(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);
        $originalPassword = $admin->password;

        $response = $this->actingAs($superAdmin)->put(route('admin.admins.update', $admin), [
            'name' => 'Renamed Owner',
            'email' => 'renamed@example.test',
            'password' => '',
            'password_confirmation' => '',
            'banquet_id' => $banquet->getKey(),
        ]);

        $response->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertSame('Renamed Owner', $admin->name);
        $this->assertSame('renamed@example.test', $admin->email);
        $this->assertSame($originalPassword, $admin->password);
    }

    #[Test]
    public function super_admin_can_reset_an_admins_password(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($superAdmin)->put(route('admin.admins.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'banquet_id' => $banquet->getKey(),
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpassword123', $admin->fresh()->password));
    }

    #[Test]
    public function super_admin_can_delete_a_banquet_admin(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($superAdmin)->delete(route('admin.admins.destroy', $admin));

        $response->assertRedirect(route('admin.admins.index'));
        $this->assertDatabaseMissing('users', ['id' => $admin->getKey()]);
    }

    #[Test]
    public function super_admin_accounts_cannot_be_edited_or_deleted_through_this_resource(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $otherSuperAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('admin.admins.edit', $otherSuperAdmin))
            ->assertNotFound();
        $this->actingAs($superAdmin)
            ->delete(route('admin.admins.destroy', $otherSuperAdmin))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $otherSuperAdmin->getKey()]);
    }

    #[Test]
    public function admin_edit_page_renders(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet, [
            'name' => 'Existing Owner',
            'email' => 'existing@example.test',
        ]);

        $response = $this->actingAs($superAdmin)->get(route('admin.admins.edit', $admin));

        $response->assertOk();
        $response->assertSee('Existing Owner');
        $response->assertSee('existing@example.test');
    }

    #[Test]
    public function admin_create_form_lists_only_unowned_venues(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $ownedBanquet = $this->makeBanquet(['name' => 'Claimed Hall']);
        $this->makeBanquetAdmin($ownedBanquet);
        $unownedBanquet = $this->makeBanquet(['name' => 'Free Hall']);

        $response = $this->actingAs($superAdmin)->get(route('admin.admins.create'));

        $response->assertOk();
        $response->assertSee('Free Hall');
        $response->assertDontSee('Claimed Hall');
        $this->assertNotNull($unownedBanquet);
    }
}
