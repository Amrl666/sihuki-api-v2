<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderFactory extends Factory
{
    protected $model = Provider::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'full_name' => $this->faker->name(),
            'specialization' => $this->faker->words(2, true),
            'is_online' => $this->faker->boolean(),
            'price_per_session' => $this->faker->numberBetween(25000, 100000),
            'bio' => $this->faker->paragraph(),
            'status' => 'pending',
            'is_verified' => $this->faker->boolean(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
