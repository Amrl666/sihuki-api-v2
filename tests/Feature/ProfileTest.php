<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'role', 'status_badges'],
                'stats' => ['consultations', 'articles_read', 'forum_posts']
            ]);
    }

    public function test_can_update_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson('/api/v1/profile', [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Updated Name');
    }

    public function test_can_get_profile_stats(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/profile/stats')
            ->assertOk()
            ->assertJsonStructure(['stats']);
    }

    public function test_can_get_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'greeting',
                'menu',
                'last_case',
                'recent_activities'
            ]);
    }
}



