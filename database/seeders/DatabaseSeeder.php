<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SiteSettingSeeder::class,
            BanquetSeeder::class,
            UserSeeder::class,
            PackageSeeder::class,
            GallerySeeder::class,
            DemoBookingSeeder::class,
        ]);
    }
}
