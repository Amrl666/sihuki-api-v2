<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConsultationFactory extends Factory
{
    protected $model = Consultation::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider_id' => Provider::factory(),
            'status' => $this->faker->randomElement(['pending_payment', 'paid', 'in_progress', 'completed']),
            'started_at' => $this->faker->optional()->dateTimeBetween('-7 days', 'now'),
            'ended_at' => $this->faker->optional()->dateTimeBetween('-7 days', 'now'),
        ];
    }
}