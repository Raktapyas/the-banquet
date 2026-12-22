<?php

namespace Tests\Feature\Admin;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use InteractsWithAdminFixtures;
    use RefreshDatabase;

    #[Test]
    public function super_admin_can_view_site_settings(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        SiteSetting::query()->create(['key' => 'site_name', 'value' => 'The Banquet']);

        $response = $this->actingAs($superAdmin)->get(route('admin.settings.edit'));

        $response->assertOk();
        $response->assertSee('Site settings');
        $response->assertSee('The Banquet');
    }

    #[Test]
    public function super_admin_can_update_site_settings(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
            'site_name' => 'The Banquet Nepal',
            'tagline' => 'Book halls across the valley',
            'phone' => '+977 9811111111',
            'address' => 'Lalitpur, Nepal',
            'whatsapp' => '9779811111111',
            'viber' => '9779811111111',
            'email' => 'hello@thebanquet.test',
            'map_embed_url' => 'https://www.google.com/maps?q=Lalitpur&output=embed',
        ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $this->assertSame('The Banquet Nepal', SiteSetting::value('site_name'));
        $this->assertSame('Lalitpur, Nepal', SiteSetting::value('address'));
        $this->assertSame('9779811111111', SiteSetting::value('whatsapp'));
    }

    #[Test]
    public function site_settings_update_validates_the_email(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
            'site_name' => 'The Banquet',
            'email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertNull(SiteSetting::value('email'));
    }

    #[Test]
    public function super_admin_can_upload_a_site_logo(): void
    {
        Storage::fake('public');
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
            'site_name' => 'The Banquet',
            'site_logo_file' => UploadedFile::fake()->image('logo.png', 400, 120),
        ]);

        $response->assertSessionHasNoErrors();
        $logo = SiteSetting::value('site_logo');
        $this->assertStringStartsWith('/storage/branding/', $logo);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $logo));
    }

    #[Test]
    public function replacing_a_site_logo_deletes_the_old_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('branding/old.png', 'old');
        SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/old.png']);
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
            'site_name' => 'The Banquet',
            'site_logo_file' => UploadedFile::fake()->image('new.png', 400, 120),
        ]);

        $response->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing('branding/old.png');
        $this->assertNotSame('/storage/branding/old.png', SiteSetting::value('site_logo'));
    }

    #[Test]
    public function removing_a_site_logo_deletes_the_file_and_setting(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('branding/logo.png', 'logo');
        SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/logo.png']);
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
            'site_name' => 'The Banquet',
            'remove_site_logo' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing('branding/logo.png');
        $this->assertNull(SiteSetting::value('site_logo'));
    }

    #[Test]
    public function site_logo_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
            'site_name' => 'The Banquet',
            'site_logo_file' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
        ]);

        $response->assertSessionHasErrors('site_logo_file');
        $this->assertNull(SiteSetting::value('site_logo'));
    }

    #[Test]
    public function public_header_footer_and_login_show_the_uploaded_logo(): void
    {
        SiteSetting::query()->create(['key' => 'site_name', 'value' => 'The Banquet']);
        SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/logo.png']);

        $this->get(route('home'))->assertOk()->assertSee('/storage/branding/logo.png');
        $this->get(route('login'))->assertOk()->assertSee('/storage/branding/logo.png');
    }

    #[Test]
    public function admin_sidebar_shows_the_uploaded_logo(): void
    {
        SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/logo.png']);
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/storage/branding/logo.png');
    }

    #[Test]
    public function brand_lockup_falls_back_when_no_logo_is_set(): void
    {
        SiteSetting::query()->create(['key' => 'site_name', 'value' => 'The Banquet']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('The Banquet')
            ->assertDontSee('/storage/branding/');
    }
}
