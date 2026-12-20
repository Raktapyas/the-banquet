<?php

namespace Tests\Unit;

use App\Enums\District;
use App\Models\Banquet;
use App\Support\ContactLinks;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ContactLinksTest extends TestCase
{
    #[Test]
    public function tel_link_strips_spaces_and_dashes(): void
    {
        $this->assertSame('tel:+9779800000000', ContactLinks::tel('+977 980-000-0000'));
    }

    #[Test]
    public function tel_link_returns_null_for_a_missing_phone(): void
    {
        $this->assertNull(ContactLinks::tel(null));
        $this->assertNull(ContactLinks::tel('   '));
    }

    #[Test]
    public function whatsapp_link_uses_digits_only(): void
    {
        $this->assertSame('https://wa.me/9779800000000', ContactLinks::whatsapp('+977 980-000-0000'));
    }

    #[Test]
    public function viber_link_encodes_the_plus_prefix(): void
    {
        $this->assertSame('viber://chat?number=%2B9779800000000', ContactLinks::viber('+977 980-000-0000'));
    }

    #[Test]
    public function map_embed_prefers_the_stored_map_url(): void
    {
        $banquet = new Banquet([
            'name' => 'Everest Banquet',
            'district' => District::Kathmandu->value,
            'map_url' => 'https://www.google.com/maps/embed?pb=demo',
        ]);

        $this->assertSame('https://www.google.com/maps/embed?pb=demo', ContactLinks::mapEmbedForBanquet($banquet));
    }

    #[Test]
    public function map_embed_uses_coordinates_when_the_map_url_is_missing(): void
    {
        $banquet = new Banquet([
            'name' => 'Everest Banquet',
            'district' => District::Kathmandu->value,
            'latitude' => '27.7172000',
            'longitude' => '85.3240000',
        ]);

        $embed = ContactLinks::mapEmbedForBanquet($banquet);

        $this->assertNotNull($embed);
        $this->assertStringContainsString('27.7172000%2C85.3240000', $embed);
        $this->assertStringContainsString('output=embed', $embed);
    }

    #[Test]
    public function map_embed_is_null_without_a_map_url_or_coordinates(): void
    {
        $banquet = new Banquet([
            'name' => 'Everest Banquet',
            'district' => District::Kathmandu->value,
        ]);

        $this->assertNull(ContactLinks::mapEmbedForBanquet($banquet));
    }

    #[Test]
    public function map_search_url_contains_the_venue_and_district(): void
    {
        $banquet = new Banquet([
            'name' => 'Everest Banquet',
            'area' => 'Naxal',
            'district' => District::Kathmandu->value,
        ]);

        $url = ContactLinks::mapSearchForBanquet($banquet);

        $this->assertStringContainsString('Everest%20Banquet', $url);
        $this->assertStringContainsString('Naxal', $url);
        $this->assertStringContainsString('Kathmandu', $url);
    }

    #[Test]
    public function site_map_embed_falls_back_to_the_address(): void
    {
        $embed = ContactLinks::siteMapEmbed([
            'map_embed_url' => '',
            'address' => 'Durbar Marg, Kathmandu',
        ]);

        $this->assertStringContainsString('Durbar%20Marg%2C%20Kathmandu', $embed);
    }
}
