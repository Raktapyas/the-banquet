<?php

namespace Database\Seeders;

use App\Enums\BanquetStatus;
use App\Enums\District;
use App\Models\Banquet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BanquetSeeder extends Seeder
{
    /**
     * Only the venue name, area, and district are real.
     * Capacity, price, amenities, description, and cover image are demo placeholders.
     * Phone, coordinates, map URL, and place ID stay null until verified in admin.
     * Cover images are illustrative Pexels photos at /images/venues/{slug}.jpg
     * (see public/images/venues/CREDITS.md).
     *
     * @var array<string, array{capacity:int, price_range:string, hall_charge:int, amenities:list<string>, description:string}>
     */
    private const DEMO_DETAILS = [
        'Everest Banquet' => [
            'capacity' => 600,
            'price_range' => 'NPR 1,800–2,800 per plate',
            'hall_charge' => 200000,
            'amenities' => ['Parking', 'Catering', 'Air conditioning', 'Bridal room'],
            'description' => 'Demo listing for Everest Banquet in Naxal, Kathmandu. Details are placeholders until verified.',
        ],
        'Godawari Village Resort' => [
            'capacity' => 800,
            'price_range' => 'NPR 1,500–2,500 per plate',
            'hall_charge' => 250000,
            'amenities' => ['Parking', 'Outdoor lawn', 'Catering', 'Guest rooms'],
            'description' => 'Demo listing for Godawari Village Resort, Lalitpur. Details are placeholders until verified.',
        ],
        'Legacy Farms & Events' => [
            'capacity' => 500,
            'price_range' => 'NPR 1,600–2,600 per plate',
            'hall_charge' => 180000,
            'amenities' => ['Parking', 'Outdoor lawn', 'Catering', 'Generator'],
            'description' => 'Demo listing for Legacy Farms & Events, Bhaktapur. Details are placeholders until verified.',
        ],
    ];

    /**
     * @var list<array{name:string, area:?string, district:District}>
     */
    private const VENUES = [
        // Kathmandu — 19
        ['name' => 'Everest Banquet', 'area' => 'Naxal', 'district' => District::Kathmandu],
        ['name' => 'Royal Ballroom', 'area' => 'Baneshwor', 'district' => District::Kathmandu],
        ['name' => 'Grand Ballroom', 'area' => null, 'district' => District::Kathmandu],
        ['name' => 'Beauty Land Wedding Palace', 'area' => 'Ratna Nagar', 'district' => District::Kathmandu],
        ['name' => 'Le Seasons Banquet', 'area' => null, 'district' => District::Kathmandu],
        ['name' => 'Maha Laxmi Banquet', 'area' => 'Sanepa', 'district' => District::Kathmandu],
        ['name' => 'Hotel Tibet', 'area' => 'Kathmandu', 'district' => District::Kathmandu],
        ['name' => 'Hotel Yellow Pagoda', 'area' => null, 'district' => District::Kathmandu],
        ['name' => 'Hotel Chautari', 'area' => 'Chabahil', 'district' => District::Kathmandu],
        ['name' => 'Hotel Visoko', 'area' => 'Tin Ku Hiti', 'district' => District::Kathmandu],
        ['name' => 'Hotel Yellow Z', 'area' => 'Thapathali', 'district' => District::Kathmandu],
        ['name' => 'Hotel Ambassador by ACE', 'area' => 'Thapathali', 'district' => District::Kathmandu],
        ['name' => 'Goldfinch Banquet', 'area' => 'Balaju', 'district' => District::Kathmandu],
        ['name' => 'Aloft Kathmandu Thamel', 'area' => null, 'district' => District::Kathmandu],
        ['name' => 'Hotel Norbulinka', 'area' => 'Boudha', 'district' => District::Kathmandu],
        ['name' => 'Shangri-La Banquet', 'area' => null, 'district' => District::Kathmandu],
        ['name' => 'Everest Hotel', 'area' => 'New Baneshwor', 'district' => District::Kathmandu],
        ['name' => 'Indreni Foodland', 'area' => 'Gairidhara', 'district' => District::Kathmandu],
        ['name' => 'Maitighar Banquet & Catering', 'area' => null, 'district' => District::Kathmandu],

        // Lalitpur — 7
        ['name' => 'Godawari Village Resort', 'area' => null, 'district' => District::Lalitpur],
        ['name' => 'Hotel Himalaya', 'area' => null, 'district' => District::Lalitpur],
        ['name' => 'Maya Manor', 'area' => 'Kupondole', 'district' => District::Lalitpur],
        ['name' => 'Lord of Drinks & Foods', 'area' => 'Nakhipot', 'district' => District::Lalitpur],
        ['name' => 'Grand Kitchen & Events', 'area' => null, 'district' => District::Lalitpur],
        ['name' => 'Chappal Heights & Gardens', 'area' => null, 'district' => District::Lalitpur],
        ['name' => 'Mahabouddha Rooftop Venue', 'area' => null, 'district' => District::Lalitpur],

        // Bhaktapur — 8
        ['name' => 'RMB Banquet', 'area' => null, 'district' => District::Bhaktapur],
        ['name' => "Dreamer's Banquet", 'area' => null, 'district' => District::Bhaktapur],
        ['name' => 'Legacy Farms & Events', 'area' => null, 'district' => District::Bhaktapur],
        ['name' => 'HBH Riverside Botanical Resort', 'area' => null, 'district' => District::Bhaktapur],
        ['name' => 'Ilaki Realm', 'area' => 'Thimi', 'district' => District::Bhaktapur],
        ['name' => 'Hotel Sanu Sukuti', 'area' => 'Thimi', 'district' => District::Bhaktapur],
        ['name' => 'Hotel Anola', 'area' => null, 'district' => District::Bhaktapur],
        ['name' => 'Pavilion Himalayas', 'area' => null, 'district' => District::Bhaktapur],
    ];

    public function run(): void
    {
        foreach (self::VENUES as $venue) {
            $demo = self::DEMO_DETAILS[$venue['name']] ?? null;
            $areaSuffix = $venue['area'] ? " in {$venue['area']}" : '';
            $slug = Str::slug($venue['name']);
            $status = app()->environment('local') ? BanquetStatus::Approved : BanquetStatus::Pending;

            Banquet::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $venue['name'],
                    'area' => $venue['area'],
                    'district' => $venue['district'],
                    'capacity' => $demo['capacity'] ?? 400,
                    'price_range' => $demo['price_range'] ?? 'Price on request',
                    'hall_charge' => $demo['hall_charge'] ?? 0,
                    'phone' => null,
                    'latitude' => null,
                    'longitude' => null,
                    'map_url' => null,
                    'place_id' => null,
                    'status' => $status,
                    'description' => $demo['description']
                        ?? "Demo listing for {$venue['name']}{$areaSuffix}. Details are placeholders until verified.",
                    'amenities' => $demo['amenities'] ?? [],
                    'cover_image' => "/images/venues/{$slug}.jpg",
                ],
            );
        }
    }
}
