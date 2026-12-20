<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const SETTINGS = [
        'site_name' => 'The Banquet',
        'tagline' => 'Find and book banquet halls across Kathmandu Valley',
        'phone' => '+977 9800000000',
        'address' => 'Durbar Marg, Kathmandu 44600, Nepal',
        'whatsapp' => '9779800000000',
        'viber' => '9779800000000',
        'email' => 'hello@thebanquet.test',
        // Generic valley-wide demo embed; the real office map is set in admin.
        'map_embed_url' => 'https://www.google.com/maps?q=Kathmandu+Valley&z=11&output=embed',
    ];

    public function run(): void
    {
        foreach (self::SETTINGS as $key => $value) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
