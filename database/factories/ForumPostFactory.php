<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\ForumThread;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ForumPost>
 */
class ForumPostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'thread_id' => ForumThread::factory(),
            'body' => $this->faker->paragraphs(3, true),
            'likes' => $this->faker->numberBetween(0, 50),
        ];
    }
}
