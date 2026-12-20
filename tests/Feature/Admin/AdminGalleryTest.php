<?php

namespace Tests\Feature\Admin;

use App\Models\GalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminGalleryTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function banquet_admin_can_add_an_image_by_path_to_their_own_venue(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->post(route('admin.gallery.store'), [
            'banquet_id' => $otherBanquet->getKey(),
            'path' => '/images/demo/hall.svg',
            'alt_text' => 'Main hall',
            'sort_order' => 1,
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gallery_images', [
            'banquet_id' => $ownBanquet->getKey(),
            'path' => '/images/demo/hall.svg',
            'alt_text' => 'Main hall',
        ]);
        $this->assertDatabaseMissing('gallery_images', [
            'banquet_id' => $otherBanquet->getKey(),
        ]);
    }

    #[Test]
    public function gallery_requires_a_path_or_an_uploaded_image(): void
    {
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->post(route('admin.gallery.store'), [
            'alt_text' => 'Missing source',
        ]);

        $response->assertSessionHasErrors(['path', 'image']);
        $this->assertSame(0, GalleryImage::query()->count());
    }

    #[Test]
    public function gallery_create_and_edit_pages_render(): void
    {
        $banquet = $this->makeBanquet();
        $image = GalleryImage::query()->create([
            'banquet_id' => $banquet->getKey(),
            'path' => '/images/own.svg',
            'is_active' => true,
        ]);
        $admin = $this->makeBanquetAdmin($banquet);

        $this->actingAs($admin)
            ->get(route('admin.gallery.create'))
            ->assertOk()
            ->assertSee('Add gallery image');

        $this->actingAs($admin)
            ->get(route('admin.gallery.edit', $image))
            ->assertOk();
    }

    #[Test]
    public function banquet_admin_sees_only_their_own_gallery_images(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        GalleryImage::query()->create([
            'banquet_id' => $ownBanquet->getKey(),
            'path' => '/images/own.svg',
            'alt_text' => 'Own Image',
            'is_active' => true,
        ]);
        GalleryImage::query()->create([
            'banquet_id' => $otherBanquet->getKey(),
            'path' => '/images/other.svg',
            'alt_text' => 'Other Image',
            'is_active' => true,
        ]);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $response = $this->actingAs($admin)->get(route('admin.gallery.index'));

        $response->assertOk();
        $response->assertSee('Own Image');
        $response->assertDontSee('Other Image');
    }

    #[Test]
    public function banquet_admin_can_update_their_own_gallery_image(): void
    {
        $banquet = $this->makeBanquet();
        $image = GalleryImage::query()->create([
            'banquet_id' => $banquet->getKey(),
            'path' => '/images/own.svg',
            'alt_text' => 'Old alt',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->patch(route('admin.gallery.update', $image), [
            'path' => '/images/own.svg',
            'alt_text' => 'New alt',
            'sort_order' => 3,
            'is_active' => '0',
        ]);

        $response->assertSessionHasNoErrors();
        $image->refresh();
        $this->assertSame('New alt', $image->alt_text);
        $this->assertSame(3, $image->sort_order);
        $this->assertFalse($image->is_active);
    }

    #[Test]
    public function banquet_admin_can_delete_their_own_gallery_image(): void
    {
        $banquet = $this->makeBanquet();
        $image = GalleryImage::query()->create([
            'banquet_id' => $banquet->getKey(),
            'path' => '/images/own.svg',
            'is_active' => true,
        ]);
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->delete(route('admin.gallery.destroy', $image));

        $response->assertRedirect(route('admin.gallery.index'));
        $this->assertDatabaseMissing('gallery_images', ['id' => $image->getKey()]);
    }

    #[Test]
    public function banquet_admin_cannot_edit_update_or_delete_another_venues_image(): void
    {
        $ownBanquet = $this->makeBanquet();
        $otherBanquet = $this->makeBanquet();
        $otherImage = GalleryImage::query()->create([
            'banquet_id' => $otherBanquet->getKey(),
            'path' => '/images/other.svg',
            'alt_text' => 'Other image',
            'is_active' => true,
        ]);
        $admin = $this->makeBanquetAdmin($ownBanquet);

        $this->actingAs($admin)
            ->get(route('admin.gallery.edit', $otherImage))
            ->assertForbidden();
        $this->actingAs($admin)
            ->patch(route('admin.gallery.update', $otherImage), ['alt_text' => 'Hijacked'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->delete(route('admin.gallery.destroy', $otherImage))
            ->assertForbidden();

        $this->assertSame('Other image', $otherImage->fresh()->alt_text);
    }

    #[Test]
    public function super_admin_can_add_an_image_for_a_chosen_venue(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $banquet = $this->makeBanquet();

        $response = $this->actingAs($superAdmin)->post(route('admin.gallery.store'), [
            'banquet_id' => $banquet->getKey(),
            'path' => '/images/demo/chosen.svg',
            'alt_text' => 'Chosen venue image',
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gallery_images', [
            'banquet_id' => $banquet->getKey(),
            'path' => '/images/demo/chosen.svg',
        ]);
    }

    #[Test]
    public function banquet_admin_can_upload_an_image_file(): void
    {
        Storage::fake('public');
        $banquet = $this->makeBanquet();
        $admin = $this->makeBanquetAdmin($banquet);

        $response = $this->actingAs($admin)->post(route('admin.gallery.store'), [
            'image' => UploadedFile::fake()->image('hall.jpg', 800, 600),
            'alt_text' => 'Uploaded hall',
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $image = GalleryImage::query()->firstOrFail();
        $this->assertStringStartsWith('/storage/gallery/', $image->path);
        $this->assertSame($banquet->getKey(), $image->banquet_id);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $image->path));
    }
}
