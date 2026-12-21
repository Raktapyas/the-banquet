<?php

namespace Database\Seeders;

use App\Models\Banquet;
use App\Models\GalleryImage;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    /**
     * Descriptive alt text for the illustrative demo gallery photos.
     *
     * @var array<string, array<int, string>>
     */
    private const GALLERY_ALT_TEXT = [
        'everest-banquet' => [
            1 => 'Banquet hall set up with chandeliers and floral decorations',
            2 => 'Indoor wedding reception tables with elegant decor',
        ],
        'godawari-village-resort' => [
            1 => 'Outdoor wedding reception with floral decor and seating',
            2 => 'Outdoor wedding arrangement with chairs, tables, and flowers on a lawn',
        ],
        'legacy-farms-events' => [
            1 => 'Rustic barn decorated with flowers for an outdoor wedding',
            2 => 'Rustic wedding reception tables with green accents and floral centerpieces',
        ],
    ];

    public function run(): void
    {
        $banquets = Banquet::query()
            ->whereIn('slug', ['everest-banquet', 'godawari-village-resort', 'legacy-farms-events'])
            ->get();

        foreach ($banquets as $banquet) {
            GalleryImage::query()
                ->where('banquet_id', $banquet->getKey())
                ->where('path', 'like', '/images/demo/%')
                ->delete();

            for ($position = 1; $position <= 2; $position++) {
                $path = "/images/venues/{$banquet->slug}-{$position}.jpg";

                GalleryImage::query()->updateOrCreate(
                    [
                        'banquet_id' => $banquet->getKey(),
                        'path' => $path,
                    ],
                    [
                        'alt_text' => self::GALLERY_ALT_TEXT[$banquet->slug][$position]
                            ?? "Photo {$position} of {$banquet->name}",
                        'sort_order' => $position,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
