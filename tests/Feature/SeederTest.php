<?php

namespace Tests\Feature;

use App\Enums\BanquetStatus;
use App\Enums\BookingStatus;
use App\Enums\District;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Banquet;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\GalleryImage;
use App\Models\Package;
use App\Models\Payment;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    #[Test]
    public function it_seeds_all_venues_with_the_correct_district_counts(): void
    {
        $this->assertSame(34, Banquet::count());
        $this->assertSame(19, Banquet::where('district', District::Kathmandu->value)->count());
        $this->assertSame(7, Banquet::where('district', District::Lalitpur->value)->count());
        $this->assertSame(8, Banquet::where('district', District::Bhaktapur->value)->count());
    }

    #[Test]
    public function it_seeds_every_venue_as_pending_and_unverified(): void
    {
        $this->assertSame(34, Banquet::where('status', BanquetStatus::Pending->value)->count());
        $this->assertSame(0, Banquet::whereNotNull('phone')->count());
        $this->assertSame(0, Banquet::whereNotNull('latitude')->count());
        $this->assertSame(0, Banquet::whereNotNull('longitude')->count());
        $this->assertSame(0, Banquet::whereNotNull('map_url')->count());
        $this->assertSame(0, Banquet::whereNotNull('place_id')->count());
    }

    #[Test]
    public function it_assigns_venues_to_the_districts_given_by_the_owner(): void
    {
        $expected = [
            'Everest Banquet' => District::Kathmandu,
            'Hotel Ambassador by ACE' => District::Kathmandu,
            'Maitighar Banquet & Catering' => District::Kathmandu,
            'Godawari Village Resort' => District::Lalitpur,
            'Mahabouddha Rooftop Venue' => District::Lalitpur,
            'Legacy Farms & Events' => District::Bhaktapur,
            'Pavilion Himalayas' => District::Bhaktapur,
        ];

        foreach ($expected as $name => $district) {
            $banquet = Banquet::query()->where('name', $name)->firstOrFail();

            $this->assertSame($district, $banquet->district, "Wrong district for {$name}.");
        }
    }

    #[Test]
    public function it_seeds_cover_and_gallery_images_that_exist_on_disk(): void
    {
        $banquets = Banquet::query()->get();

        $this->assertCount(34, $banquets);

        foreach ($banquets as $banquet) {
            $this->assertSame("/images/venues/{$banquet->slug}.jpg", $banquet->cover_image);

            $path = public_path(ltrim((string) $banquet->cover_image, '/'));
            $this->assertFileExists($path, "Missing cover image for {$banquet->name}.");
            $size = getimagesize($path);
            $this->assertNotFalse($size);
            $this->assertSame(1200, $size[0]);
            $this->assertSame(800, $size[1]);
        }

        $images = GalleryImage::query()->get();
        $this->assertCount(6, $images);

        foreach ($images as $image) {
            $this->assertStringStartsWith('/images/venues/', $image->path);

            $path = public_path(ltrim($image->path, '/'));
            $this->assertFileExists($path, "Missing gallery image {$image->path}.");
            $size = getimagesize($path);
            $this->assertNotFalse($size);
            $this->assertSame(900, $size[0]);
            $this->assertSame(675, $size[1]);
            $this->assertNotSame('', trim((string) $image->alt_text));
            $this->assertStringNotContainsString('Placeholder', (string) $image->alt_text);
        }
    }

    #[Test]
    public function it_seeds_venues_as_approved_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->seed();

        $this->assertSame(34, Banquet::where('status', BanquetStatus::Approved->value)->count());
        $this->assertSame(0, Banquet::where('status', BanquetStatus::Pending->value)->count());
        $this->assertSame(0, Banquet::whereNotNull('phone')->count());
    }

    #[Test]
    public function locally_seeded_venues_appear_on_the_public_listing(): void
    {
        $this->app['env'] = 'local';

        $this->seed();

        $this->get(route('banquets.index'))
            ->assertOk()
            ->assertSee('Aloft Kathmandu Thamel')
            ->assertSee('Everest Banquet')
            ->assertSee('Godawari Village Resort');

        $this->get(route('banquets.index', ['district' => 'bhaktapur']))
            ->assertOk()
            ->assertSee('Legacy Farms & Events')
            ->assertSee('Pavilion Himalayas');
    }

    #[Test]
    public function it_seeds_one_super_admin_and_three_demo_banquet_admins(): void
    {
        $superAdmins = User::query()->where('role', UserRole::SuperAdmin->value)->get();
        $this->assertCount(1, $superAdmins);
        $this->assertNull($superAdmins->first()->banquet_id);

        $banquetAdmins = User::query()->where('role', UserRole::BanquetAdmin->value)->get();
        $this->assertCount(3, $banquetAdmins);
        $this->assertEqualsCanonicalizing(
            ['everest-banquet', 'godawari-village-resort', 'legacy-farms-events'],
            $banquetAdmins->map(fn (User $user) => $user->banquet?->slug)->all(),
        );

        $this->assertSame(31, Banquet::query()->doesntHave('admin')->count());
    }

    #[Test]
    public function it_seeds_three_packages_for_each_demo_venue(): void
    {
        $this->assertSame(9, Package::count());
        $this->assertSame(3, Package::query()->where('includes_hall', true)->count());
        $this->assertSame(6, Package::query()->where('includes_hall', false)->count());
    }

    #[Test]
    public function it_seeds_site_settings(): void
    {
        $this->assertSame(8, SiteSetting::count());
        $this->assertSame('The Banquet', SiteSetting::value('site_name'));
        $this->assertNotNull(SiteSetting::value('phone'));
        $this->assertNotNull(SiteSetting::value('address'));
    }

    #[Test]
    public function it_seeds_demo_bookings_with_pricing_slots_and_payments(): void
    {
        $this->assertSame(3, Booking::count());
        $this->assertSame(3, Payment::count());
        $this->assertSame(2, BookingSlot::count());

        $confirmed = Booking::query()->where('booking_code', 'TB-DEMO-001')->firstOrFail();
        $this->assertSame(BookingStatus::Confirmed, $confirmed->status);
        $this->assertSame('660000.00', $confirmed->total_amount);
        $this->assertCount(1, $confirmed->slots);
        $this->assertSame(PaymentStatus::Success, $confirmed->payments()->firstOrFail()->status);

        $pending = Booking::query()->where('booking_code', 'TB-DEMO-002')->firstOrFail();
        $this->assertSame(BookingStatus::PendingPayment, $pending->status);
        $this->assertSame('550000.00', $pending->total_amount);
        $this->assertCount(1, $pending->slots);
        $this->assertNotNull($pending->expires_at);
        $this->assertTrue(
            $pending->expires_at->between(now()->subMinute(), now()->addMinutes(31)),
            'Seeded pending_payment booking should expire about 30 minutes after seeding.',
        );

        $pendingPayment = $pending->payments()->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $pendingPayment->status);
        $this->assertSame('PIDX-DEMO-001', $pendingPayment->provider_pidx);
        $this->assertSame('DEMO-KHALTI-001', $pendingPayment->transaction_uuid);
        $this->assertSame(
            $pendingPayment->transaction_uuid,
            $pendingPayment->request_payload['purchase_order_id'] ?? null,
        );

        $rejected = Booking::query()->where('booking_code', 'TB-DEMO-003')->firstOrFail();
        $this->assertSame(BookingStatus::Rejected, $rejected->status);
        $this->assertSame('435000.00', $rejected->total_amount);
        $this->assertCount(0, $rejected->slots);
        $this->assertSame(PaymentStatus::Failed, $rejected->payments()->firstOrFail()->status);
    }

    #[Test]
    public function seeding_twice_does_not_duplicate_records(): void
    {
        $this->seed();

        $this->assertSame(34, Banquet::count());
        $this->assertSame(4, User::count());
        $this->assertSame(9, Package::count());
        $this->assertSame(6, GalleryImage::count());
        $this->assertSame(3, Booking::count());
        $this->assertSame(3, Payment::count());
        $this->assertSame(2, BookingSlot::count());
        $this->assertSame(8, SiteSetting::count());
    }
}
