<?php

namespace Database\Seeders;

use App\Enums\PackageType;
use App\Models\Banquet;
use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * @var list<array{name:string, slug:string, type:PackageType, description:string, price_per_plate:int, includes_hall:bool, features:list<string>, sort_order:int}>
     */
    private const PACKAGES = [
        [
            'name' => 'Wedding Celebration',
            'slug' => 'wedding-celebration',
            'type' => PackageType::Wedding,
            'description' => 'All-inclusive demo wedding package with hall, stage, and catering.',
            'price_per_plate' => 2200,
            'includes_hall' => true,
            'features' => ['Hall included', 'Bridal room', 'Four-course menu', 'Stage decoration'],
            'sort_order' => 1,
        ],
        [
            'name' => 'Party Package',
            'slug' => 'party-package',
            'type' => PackageType::Party,
            'description' => 'Demo party package with buffet and basic event setup. Hall charge is separate.',
            'price_per_plate' => 1500,
            'includes_hall' => false,
            'features' => ['DJ setup', 'Buffet menu', 'Basic decoration', 'Parking'],
            'sort_order' => 2,
        ],
        [
            'name' => 'Corporate Package',
            'slug' => 'corporate-package',
            'type' => PackageType::Corporate,
            'description' => 'Demo corporate package for meetings, trainings, and company events. Hall charge is separate.',
            'price_per_plate' => 1700,
            'includes_hall' => false,
            'features' => ['Projector', 'Microphone', 'Executive buffet', 'Wi-Fi'],
            'sort_order' => 3,
        ],
    ];

    public function run(): void
    {
        $banquets = Banquet::query()
            ->whereIn('slug', ['everest-banquet', 'godawari-village-resort', 'legacy-farms-events'])
            ->get();

        foreach ($banquets as $banquet) {
            foreach (self::PACKAGES as $package) {
                Package::query()->updateOrCreate(
                    [
                        'banquet_id' => $banquet->getKey(),
                        'slug' => $package['slug'],
                    ],
                    [
                        'name' => $package['name'],
                        'type' => $package['type'],
                        'description' => $package['description'],
                        'price_per_plate' => $package['price_per_plate'],
                        'includes_hall' => $package['includes_hall'],
                        'features' => $package['features'],
                        'image_path' => null,
                        'is_active' => true,
                        'sort_order' => $package['sort_order'],
                    ],
                );
            }
        }
    }
}
