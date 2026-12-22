<?php

namespace Tests\Feature\Admin;

use App\Enums\BanquetStatus;
use App\Enums\District;
use App\Models\Banquet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminVenueTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function super_admin_can_create_a_venue_and_it_starts_pending(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.banquets.store'), $this->validBanquetPayload());

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('banquets', [
            'slug' => 'himalaya-hall',
            'district' => District::Kathmandu->value,
            'status' => BanquetStatus::Pending->value,
        ]);
    }

    #[Test]
    public function venue_creation_rejects_a_district_outside_the_enum(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.banquets.store'), $this->validBanquetPayload([
                'district' => 'pokhara',
            ]));

        $response->assertSessionHasErrors('district');
        $this->assertDatabaseMissing('banquets', ['slug' => 'himalaya-hall']);
    }

    #[Test]
    public function super_admin_can_approve_a_pending_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet(['status' => BanquetStatus::Pending]);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.banquets.approve', $banquet));

        $response->assertRedirect();
        $this->assertSame(BanquetStatus::Approved, $banquet->fresh()->status);
    }

    #[Test]
    public function super_admin_can_reject_a_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet(['status' => BanquetStatus::Pending]);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.banquets.reject', $banquet));

        $response->assertRedirect();
        $this->assertSame(BanquetStatus::Rejected, $banquet->fresh()->status);
    }

    #[Test]
    public function super_admin_can_update_a_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $response = $this->actingAs($superAdmin)
            ->put(route('admin.banquets.update', $banquet), $this->validBanquetPayload([
                'slug' => $banquet->slug,
                'name' => 'Updated Hall',
                'district' => District::Lalitpur->value,
            ]));

        $response->assertSessionHasNoErrors();
        $banquet->refresh();
        $this->assertSame('Updated Hall', $banquet->name);
        $this->assertSame(District::Lalitpur, $banquet->district);
    }

    #[Test]
    public function super_admin_can_soft_delete_a_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $response = $this->actingAs($superAdmin)
            ->delete(route('admin.banquets.destroy', $banquet));

        $response->assertRedirect(route('admin.banquets.index'));
        $this->assertSoftDeleted('banquets', ['id' => $banquet->getKey()]);
    }

    #[Test]
    public function banquet_admin_sees_only_their_own_venue_in_the_index(): void
    {
        $ownBanquet = $this->makeBanquet(['name' => 'Own Venue']);
        $otherBanquet = $this->makeBanquet(['name' => 'Other Venue']);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('admin.banquets.index'));

        $response->assertOk();
        $response->assertSee('Own Venue');
        $response->assertDontSee('Other Venue');
    }

    #[Test]
    public function banquet_admin_can_update_their_own_venue(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->put(route('admin.banquets.update', $banquet), $this->validBanquetPayload([
                'slug' => $banquet->slug,
                'name' => 'Owner Renamed Hall',
                'capacity' => 500,
            ]));

        $response->assertSessionHasNoErrors();
        $banquet->refresh();
        $this->assertSame('Owner Renamed Hall', $banquet->name);
        $this->assertSame(500, $banquet->capacity);
        $this->assertSame(BanquetStatus::Pending, $banquet->status);
    }

    #[Test]
    public function banquet_admin_cannot_edit_another_venue(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->get(route('admin.banquets.edit', $otherBanquet))
            ->assertForbidden();
    }

    #[Test]
    public function banquet_admin_cannot_update_another_venue(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->put(route('admin.banquets.update', $otherBanquet), $this->validBanquetPayload([
                'slug' => $otherBanquet->slug,
                'name' => 'Hijacked Venue',
            ]))
            ->assertForbidden();

        $this->assertNotSame('Hijacked Venue', $otherBanquet->fresh()->name);
    }

    #[Test]
    public function banquet_admin_cannot_approve_or_reject_their_venue(): void
    {
        $banquet = $this->makeBanquet(['status' => BanquetStatus::Pending]);
        $admin = $this->makeBanquetAdmin($banquet);

        $this->actingAs($admin)
            ->post(route('admin.banquets.approve', $banquet))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.banquets.reject', $banquet))
            ->assertForbidden();

        $this->assertSame(BanquetStatus::Pending, $banquet->fresh()->status);
    }

    #[Test]
    public function banquet_admin_cannot_create_or_delete_venues(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $this->actingAs($admin)
            ->get(route('admin.banquets.create'))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.banquets.store'), $this->validBanquetPayload())
            ->assertForbidden();
        $this->actingAs($admin)
            ->delete(route('admin.banquets.destroy', $banquet))
            ->assertForbidden();

        $this->assertDatabaseMissing('banquets', ['slug' => 'himalaya-hall']);
        $this->assertNotSoftDeleted('banquets', ['id' => $banquet->getKey()]);
    }

    #[Test]
    public function venue_create_and_edit_pages_render(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $this->actingAs($superAdmin)
            ->get(route('admin.banquets.create'))
            ->assertOk()
            ->assertSee('New venue');

        $this->actingAs($superAdmin)
            ->get(route('admin.banquets.edit', $banquet))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.banquets.edit', $banquet))
            ->assertOk();
    }

    #[Test]
    public function super_admin_can_filter_venues_by_status(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $this->makeBanquet(['name' => 'Pending Place', 'status' => BanquetStatus::Pending]);
        $this->makeBanquet(['name' => 'Approved Place', 'status' => BanquetStatus::Approved]);

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.banquets.index', ['status' => 'pending']));

        $response->assertOk();
        $response->assertSee('Pending Place');
        $response->assertDontSee('Approved Place');
    }

    #[Test]
    public function super_admin_can_upload_a_venue_cover_photo(): void
    {
        Storage::fake('public');
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.banquets.store'), $this->validBanquetPayload([
                'cover_image_file' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
            ]));

        $response->assertSessionHasNoErrors();
        $banquet = Banquet::query()->where('slug', 'himalaya-hall')->firstOrFail();
        $this->assertStringStartsWith('/storage/gallery/', $banquet->cover_image);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $banquet->cover_image));
    }

    #[Test]
    public function banquet_admin_can_replace_their_venue_cover_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('gallery/old.jpg', 'old');
        $banquet = $this->makeBanquet(['cover_image' => '/storage/gallery/old.jpg']);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->put(route('admin.banquets.update', $banquet), $this->validBanquetPayload([
                'slug' => $banquet->slug,
                'cover_image_file' => UploadedFile::fake()->image('new.jpg', 1200, 800),
            ]));

        $response->assertSessionHasNoErrors();
        $banquet->refresh();
        $this->assertStringStartsWith('/storage/gallery/', $banquet->cover_image);
        Storage::disk('public')->assertMissing('gallery/old.jpg');
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $banquet->cover_image));
    }

    #[Test]
    public function clearing_a_venue_cover_removes_the_uploaded_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('gallery/old.jpg', 'old');
        $banquet = $this->makeBanquet(['cover_image' => '/storage/gallery/old.jpg']);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)
            ->put(route('admin.banquets.update', $banquet), $this->validBanquetPayload([
                'slug' => $banquet->slug,
                'cover_image' => null,
            ]));

        $response->assertSessionHasNoErrors();
        $this->assertNull($banquet->fresh()->cover_image);
        Storage::disk('public')->assertMissing('gallery/old.jpg');
    }

    #[Test]
    public function venue_cover_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.banquets.store'), $this->validBanquetPayload([
                'cover_image_file' => UploadedFile::fake()->create('cover.txt', 10, 'text/plain'),
            ]));

        $response->assertSessionHasErrors('cover_image_file');
        $this->assertDatabaseMissing('banquets', ['slug' => 'himalaya-hall']);
    }

    #[Test]
    public function venue_form_renders_the_cover_upload_input(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $this->actingAs($superAdmin)
            ->get(route('admin.banquets.edit', $banquet))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="cover_image_file"', false);
    }
}
