<?php

namespace Tests\Feature\Admin;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
