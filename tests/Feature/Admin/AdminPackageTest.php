<?php

namespace Tests\Feature\Admin;

use App\Enums\PackageType;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPackageTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPackagePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Royal Wedding',
            'slug' => 'royal-wedding',
            'type' => PackageType::Wedding->value,
            'description' => 'Full wedding setup.',
            'price_per_plate' => 2000,
            'includes_hall' => '1',
            'features' => "Hall\nStage decoration",
            'image_path' => null,
            'is_active' => '1',
            'sort_order' => 2,
        ], $overrides);
    }

    #[Test]
    public function banquet_admin_can_create_a_package_for_their_own_venue(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), $this->validPackagePayload([
            'banquet_id' => $otherBanquet->getKey(),
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', [
            'banquet_id' => $ownBanquet->getKey(),
            'slug' => 'royal-wedding',
            'price_per_plate' => 2000,
        ]);
        $this->assertDatabaseMissing('packages', [
            'banquet_id' => $otherBanquet->getKey(),
            'slug' => 'royal-wedding',
        ]);
    }

    #[Test]
    public function package_create_and_edit_pages_render(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $package = $this->makePackage($banquet);
        $admin = $this->makeBanquetAdmin($banquet);

        $this->actingAs($admin)
            ->get(route('admin.packages.create'))
            ->assertOk()
            ->assertSee('Add package');

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $package))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('admin.packages.create', ['banquet' => $banquet->slug]))
            ->assertOk();
    }

    #[Test]
    public function banquet_admin_sees_only_their_own_packages(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $this->makePackage($ownBanquet, ['name' => 'Own Package']);
        $this->makePackage($otherBanquet, ['name' => 'Other Package']);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('admin.packages.index'));

        $response->assertOk();
        $response->assertSee('Own Package');
        $response->assertDontSee('Other Package');
    }

    #[Test]
    public function banquet_admin_can_update_their_own_package(): void
    {
        $banquet = $this->makeBanquet();
        $package = $this->makePackage($banquet);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->put(
            route('admin.packages.update', $package),
            $this->validPackagePayload([
                'slug' => $package->slug,
                'name' => 'Updated Package',
                'price_per_plate' => 2500,
            ]),
        );

        $response->assertSessionHasNoErrors();
        $package->refresh();
        $this->assertSame('Updated Package', $package->name);
        $this->assertSame('2500.00', $package->price_per_plate);
    }

    #[Test]
    public function banquet_admin_can_delete_their_own_package(): void
    {
        $banquet = $this->makeBanquet();
        $package = $this->makePackage($banquet);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->delete(route('admin.packages.destroy', $package));

        $response->assertRedirect(route('admin.packages.index'));
        $this->assertSoftDeleted('packages', ['id' => $package->getKey()]);
    }

    #[Test]
    public function banquet_admin_cannot_edit_or_update_another_venues_package(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherPackage = $this->makePackage($otherBanquet);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $otherPackage))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.packages.update', $otherPackage), $this->validPackagePayload([
                'slug' => $otherPackage->slug,
                'name' => 'Hijacked Package',
            ]))
            ->assertForbidden();

        $this->assertNotSame('Hijacked Package', $otherPackage->fresh()->name);
    }

    #[Test]
    public function banquet_admin_cannot_delete_another_venues_package(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherPackage = $this->makePackage($otherBanquet);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->delete(route('admin.packages.destroy', $otherPackage))
            ->assertForbidden();

        $this->assertNotSoftDeleted('packages', ['id' => $otherPackage->getKey()]);
    }

    #[Test]
    public function super_admin_can_create_a_package_for_a_chosen_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $response = $this->actingAs($superAdmin)->post(route('admin.packages.store'), $this->validPackagePayload([
            'banquet_id' => $banquet->getKey(),
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', [
            'banquet_id' => $banquet->getKey(),
            'slug' => 'royal-wedding',
        ]);
    }

    #[Test]
    public function package_creation_rejects_an_invalid_type(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), $this->validPackagePayload([
            'type' => 'festival',
        ]));

        $response->assertSessionHasErrors('type');
        $this->assertDatabaseMissing('packages', ['slug' => 'royal-wedding']);
    }

    #[Test]
    public function package_slug_can_repeat_across_different_venues(): void
    {
        $firstBanquet = $this->makeBanquet();
        $secondBanquet = $this->makeBanquet();
        $this->makePackage($firstBanquet, ['slug' => 'royal-wedding']);
        $admin = $this->makeBanquetAdmin($secondBanquet);

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), $this->validPackagePayload([
            'slug' => 'royal-wedding',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertSame(1, Package::query()->where('banquet_id', $secondBanquet->getKey())->count());
    }

    #[Test]
    public function package_creation_requires_a_unique_slug_within_a_venue(): void
    {
        $banquet = $this->makeBanquet();
        $this->makePackage($banquet, ['slug' => 'royal-wedding']);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), $this->validPackagePayload([
            'slug' => 'royal-wedding',
        ]));

        $response->assertSessionHasErrors('slug');
    }
}
