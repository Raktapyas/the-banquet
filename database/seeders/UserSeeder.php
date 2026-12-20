<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Banquet;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DEMO_ADMIN_PASSWORD', 'password');

        User::query()->updateOrCreate(
            ['email' => 'superadmin@thebanquet.test'],
            [
                'name' => 'Platform Owner',
                'password' => $password,
                'role' => UserRole::SuperAdmin,
                'banquet_id' => null,
                'email_verified_at' => now(),
            ],
        );

        $banquetAdmins = [
            ['email' => 'everest@thebanquet.test', 'name' => 'Everest Banquet Admin', 'banquet_slug' => 'everest-banquet'],
            ['email' => 'godawari@thebanquet.test', 'name' => 'Godawari Village Resort Admin', 'banquet_slug' => 'godawari-village-resort'],
            ['email' => 'legacy@thebanquet.test', 'name' => 'Legacy Farms & Events Admin', 'banquet_slug' => 'legacy-farms-events'],
        ];

        foreach ($banquetAdmins as $admin) {
            $banquet = Banquet::query()->where('slug', $admin['banquet_slug'])->firstOrFail();

            User::query()->updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => $password,
                    'role' => UserRole::BanquetAdmin,
                    'banquet_id' => $banquet->getKey(),
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
