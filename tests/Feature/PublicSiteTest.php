<?php

namespace Tests\Feature;

use App\Enums\BanquetStatus;
use App\Enums\District;
use App\Enums\PackageType;
use App\Models\Banquet;
use App\Models\GalleryImage;
use App\Models\Package;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SiteSettingSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeBanquet(array $overrides = []): Banquet
    {
        return Banquet::query()->create(array_merge([
            'name' => 'Himalaya Grand Hall',
            'slug' => 'himalaya-grand-hall',
            'area' => 'Baneshwor',
            'district' => District::Kathmandu,
            'capacity' => 500,
            'price_range' => 'NPR 1,800–2,500 per plate',
            'hall_charge' => 150000,
            'status' => BanquetStatus::Approved,
            'description' => 'A bright banquet hall in Baneshwor.',
            'amenities' => ['Parking', 'Catering'],
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePackage(Banquet $banquet, array $overrides = []): Package
    {
        return Package::query()->create(array_merge([
            'banquet_id' => $banquet->getKey(),
            'name' => 'Wedding Celebration',
            'slug' => 'wedding-celebration',
            'type' => PackageType::Wedding,
            'description' => 'Demo wedding package.',
            'price_per_plate' => 2000,
            'includes_hall' => true,
            'features' => ['Hall included', 'Stage'],
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    #[Test]
    public function homepage_renders_three_district_cards_with_approved_counts(): void
    {
        $this->makeBanquet(['name' => 'Kathmandu One', 'slug' => 'kathmandu-one']);
        $this->makeBanquet(['name' => 'Kathmandu Two', 'slug' => 'kathmandu-two']);
        $this->makeBanquet(['name' => 'Lalitpur One', 'slug' => 'lalitpur-one', 'district' => District::Lalitpur]);
        $this->makeBanquet([
            'name' => 'Bhaktapur Pending',
            'slug' => 'bhaktapur-pending',
            'district' => District::Bhaktapur,
            'status' => BanquetStatus::Pending,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Kathmandu');
        $response->assertSee('Lalitpur');
        $response->assertSee('Bhaktapur');
        $response->assertSee('2 approved venues');
        $response->assertSee('0 approved venues');

        $cards = collect($response->viewData('districtCards'))
            ->keyBy(fn (array $card) => $card['district']->value);

        $this->assertCount(3, $cards);
        $this->assertSame(2, $cards['kathmandu']['count']);
        $this->assertSame(1, $cards['lalitpur']['count']);
        $this->assertSame(0, $cards['bhaktapur']['count']);
    }

    #[Test]
    public function homepage_shows_approved_venues_but_not_pending_ones(): void
    {
        $this->makeBanquet(['name' => 'Approved Grand Hall', 'slug' => 'approved-grand-hall']);
        $this->makeBanquet([
            'name' => 'Pending Secret Hall',
            'slug' => 'pending-secret-hall',
            'status' => BanquetStatus::Pending,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Approved Grand Hall');
        $response->assertDontSee('Pending Secret Hall');
    }

    #[Test]
    public function homepage_shows_a_friendly_empty_state_when_no_venues_are_approved(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Venues are being verified');
        $response->assertSee('0 approved venues');
    }

    #[Test]
    public function venue_listing_shows_only_approved_venues(): void
    {
        $this->makeBanquet(['name' => 'Approved Grand Hall', 'slug' => 'approved-grand-hall']);
        $this->makeBanquet([
            'name' => 'Pending Secret Hall',
            'slug' => 'pending-secret-hall',
            'status' => BanquetStatus::Pending,
        ]);

        $response = $this->get(route('banquets.index'));

        $response->assertOk();
        $response->assertSee('Approved Grand Hall');
        $response->assertDontSee('Pending Secret Hall');
    }

    #[Test]
    public function venue_listing_filters_by_district(): void
    {
        $this->makeBanquet(['name' => 'Kathmandu Grand', 'slug' => 'kathmandu-grand']);
        $this->makeBanquet([
            'name' => 'Lalitpur Garden',
            'slug' => 'lalitpur-garden',
            'district' => District::Lalitpur,
        ]);

        $response = $this->get(route('banquets.index', ['district' => 'kathmandu']));

        $response->assertOk();
        $response->assertSee('Kathmandu Grand');
        $response->assertDontSee('Lalitpur Garden');
    }

    #[Test]
    public function venue_listing_filters_by_minimum_capacity(): void
    {
        $this->makeBanquet(['name' => 'Small Hall', 'slug' => 'small-hall', 'capacity' => 250]);
        $this->makeBanquet(['name' => 'Large Hall', 'slug' => 'large-hall', 'capacity' => 800]);

        $response = $this->get(route('banquets.index', ['min_capacity' => 600]));

        $response->assertOk();
        $response->assertSee('Large Hall');
        $response->assertDontSee('Small Hall');
    }

    #[Test]
    public function venue_listing_filters_by_max_price_per_plate(): void
    {
        $cheap = $this->makeBanquet(['name' => 'Budget Hall', 'slug' => 'budget-hall']);
        $this->makePackage($cheap, ['slug' => 'budget-package', 'price_per_plate' => 1500]);

        $expensive = $this->makeBanquet(['name' => 'Luxury Hall', 'slug' => 'luxury-hall']);
        $this->makePackage($expensive, ['slug' => 'luxury-package', 'price_per_plate' => 3000]);

        $response = $this->get(route('banquets.index', ['max_price' => 2000]));

        $response->assertOk();
        $response->assertSee('Budget Hall');
        $response->assertDontSee('Luxury Hall');
    }

    #[Test]
    public function venue_listing_rejects_an_unknown_district(): void
    {
        $response = $this->get('/banquets?district=pokhara');

        $response->assertStatus(302);
        $response->assertSessionHasErrors('district');
    }

    #[Test]
    public function venue_detail_shows_venue_details_district_badge_packages_and_tap_to_call(): void
    {
        $banquet = $this->makeBanquet([
            'name' => 'Everest Grand Hall',
            'slug' => 'everest-grand-hall',
            'phone' => '+977-9800000001',
        ]);
        $this->makePackage($banquet);
        GalleryImage::query()->create([
            'banquet_id' => $banquet->getKey(),
            'path' => '/images/demo/everest-banquet-1.svg',
            'alt_text' => 'Everest gallery one',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('Everest Grand Hall');
        $response->assertSee('Kathmandu');
        $response->assertSee('Up to 500 guests');
        $response->assertSee('150,000');
        $response->assertSee('Parking');
        $response->assertSee('Catering');
        $response->assertSee('Wedding Celebration');
        $response->assertSee('tel:+9779800000001', false);
        $response->assertSee('Exact map pin is being verified');
        $response->assertSee('Open in Google Maps');
    }

    #[Test]
    public function venue_detail_embeds_the_stored_map_url(): void
    {
        $banquet = $this->makeBanquet([
            'map_url' => 'https://www.google.com/maps/embed?pb=demo-venue-map',
        ]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('<iframe', false);
        $response->assertSee('https://www.google.com/maps/embed?pb=demo-venue-map', false);
    }

    #[Test]
    public function venue_detail_builds_a_map_embed_from_coordinates(): void
    {
        $banquet = $this->makeBanquet([
            'latitude' => 27.7172,
            'longitude' => 85.3240,
        ]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('<iframe', false);
        $response->assertSee('output=embed', false);
    }

    #[Test]
    public function pending_venue_detail_returns_not_found(): void
    {
        $banquet = $this->makeBanquet([
            'name' => 'Pending Palace',
            'slug' => 'pending-palace',
            'status' => BanquetStatus::Pending,
        ]);

        $this->get(route('banquets.show', $banquet))->assertNotFound();
    }

    #[Test]
    public function venue_detail_falls_back_to_the_site_phone_when_the_venue_has_none(): void
    {
        $banquet = $this->makeBanquet(['phone' => null]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('Call to book');
        $response->assertSee('tel:+9779800000000', false);
    }

    #[Test]
    public function venue_detail_shows_a_mobile_booking_action_bar(): void
    {
        $banquet = $this->makeBanquet([
            'name' => 'Everest Grand Hall',
            'slug' => 'everest-grand-hall',
            'phone' => '+977-9800000001',
        ]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('aria-label="Venue booking actions"', false);
        $response->assertSee('Check availability');
        $response->assertSee('tel:+9779800000001', false);
        $response->assertSee('env(safe-area-inset-bottom)', false);
        $response->assertSee('h-24 lg:hidden', false);
    }

    #[Test]
    public function venue_detail_uses_the_site_phone_in_the_mobile_action_bar_when_venue_has_none(): void
    {
        $banquet = $this->makeBanquet(['name' => 'No Phone Hall', 'slug' => 'no-phone-hall', 'phone' => null]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('aria-label="Venue booking actions"', false);
        $response->assertSee('tel:+9779800000000', false);
    }

    #[Test]
    public function venue_and_booking_pages_use_thumb_sized_breadcrumb_links(): void
    {
        $banquet = $this->makeBanquet(['name' => 'Breadcrumb Hall', 'slug' => 'breadcrumb-hall']);

        $venueResponse = $this->get(route('banquets.show', $banquet));
        $bookingResponse = $this->get(route('bookings.create', $banquet));

        $venueResponse->assertOk();
        $bookingResponse->assertOk();

        foreach ([$venueResponse, $bookingResponse] as $response) {
            $response->assertSee('inline-flex min-h-11 items-center rounded hover:text-brand-700', false);
            $response->assertDontSee('inline-flex min-h-8 items-center rounded hover:text-brand-700', false);
        }
    }

    #[Test]
    public function venue_detail_cover_prioritizes_the_lcp_image(): void
    {
        $banquet = $this->makeBanquet([
            'name' => 'LCP Hall',
            'slug' => 'lcp-hall',
            'cover_image' => '/images/demo/everest-banquet-1.svg',
        ]);

        $response = $this->get(route('banquets.show', $banquet));

        $response->assertOk();
        $response->assertSee('fetchpriority="high"', false);
        $response->assertSee('/images/demo/everest-banquet-1.svg', false);
    }

    #[Test]
    public function contact_page_shows_tap_to_call_messaging_and_map_embed(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('Talk to The Banquet');
        $response->assertSee('tel:+9779800000000', false);
        $response->assertSee('https://wa.me/9779800000000', false);
        $response->assertSee('viber://chat?number=%2B9779800000000', false);
        $response->assertSee('mailto:hello@thebanquet.test', false);
        $response->assertSee('Durbar Marg');
        $response->assertSee('<iframe', false);
        $response->assertSee('google.com/maps', false);
    }

    #[Test]
    public function contact_page_shows_an_approved_venue_enquiry(): void
    {
        $banquet = $this->makeBanquet(['name' => 'Lalitpur Garden', 'slug' => 'lalitpur-garden']);

        $response = $this->get(route('contact', ['venue' => $banquet->slug]));

        $response->assertOk();
        $response->assertSee('Enquiring about');
        $response->assertSee('Lalitpur Garden');
    }

    #[Test]
    public function contact_page_ignores_a_pending_venue_enquiry(): void
    {
        $banquet = $this->makeBanquet([
            'name' => 'Pending Palace',
            'slug' => 'pending-palace',
            'status' => BanquetStatus::Pending,
        ]);

        $response = $this->get(route('contact', ['venue' => $banquet->slug]));

        $response->assertOk();
        $response->assertDontSee('Enquiring about');
        $response->assertDontSee('Pending Palace');
    }

    #[Test]
    public function contact_page_shows_a_share_qr_for_the_site_url(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('Share The Banquet');
        $response->assertSee('Scan to open the site on your phone');
        $response->assertSee('<svg', false);
        $response->assertSee('aria-label="QR code to open The Banquet"', false);
        $response->assertSee('href="'.route('home').'"', false);
        $response->assertSee('Point your phone camera at the code to open The Banquet.');
    }

    #[Test]
    public function public_layout_links_to_public_pages_and_never_to_registration(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('banquets.index'), false);
        $response->assertSee(route('contact'), false);
        $response->assertSee('Login');
        $response->assertDontSee('/register', false);
    }
}
