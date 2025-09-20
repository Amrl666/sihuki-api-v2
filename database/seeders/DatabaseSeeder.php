<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Provider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin user
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'role' => 'admin',
                'password' => 'admin12345',
                'is_active' => true,
            ]
        );

        $categories = [
            'Perizinan Usaha', 'Merek Dagang', 'Kontrak Bisnis', 'Ketentuan Ketenagakerjaan', 'Sengketa Perdata'
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate([
                'slug' => Str::slug($name)
            ], [
                'name' => $name,
                'description' => null,
            ]);
        }

        // Create sample providers
        for ($i = 1; $i <= 5; $i++) {
            $user = User::firstOrCreate(
                ['email' => "provider$i@example.com"],
                [
                    'name' => "Ahli Hukum $i",
                    'role' => 'provider',
                    'password' => 'secret123',
                    'is_active' => true,
                ]
            );

            Provider::updateOrCreate([
                'user_id' => $user->id,
            ], [
                'full_name' => $user->name,
                'specialization' => fake()->randomElement($categories),
                'is_online' => (bool) rand(0, 1),
                'price_per_session' => rand(25000, 75000),
                'bio' => fake()->sentence(12),
                'status' => 'approved',
            ]);
        }

        $this->call([
            ContentSeeder::class,
            CaseCategorySeeder::class,
        ]);
    }
}
