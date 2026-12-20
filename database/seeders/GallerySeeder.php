<?php

namespace Database\Seeders;

use App\Models\Banquet;
use App\Models\GalleryImage;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $banquets = Banquet::query()
            ->whereIn('slug', ['everest-banquet', 'godawari-village-resort', 'legacy-farms-events'])
            ->get();

        foreach ($banquets as $banquet) {
            for ($position = 1; $position <= 2; $position++) {
                $path = "/images/demo/{$banquet->slug}-{$position}.svg";

                GalleryImage::query()->updateOrCreate(
                    [
                        'banquet_id' => $banquet->getKey(),
                        'path' => $path,
                    ],
                    [
                        'alt_text' => "Placeholder gallery image {$position} for {$banquet->name}",
                        'sort_order' => $position,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
