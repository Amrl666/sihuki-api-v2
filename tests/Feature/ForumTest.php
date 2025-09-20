<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_hot_topics(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/forum/hot')
            ->assertOk();
    }

    public function test_can_list_forum_threads(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/forum')
            ->assertOk();
    }

    public function test_can_search_forum_threads(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/forum/search?q=test')
            ->assertOk();
    }

    public function test_can_create_forum_thread(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/forum', [
                'title' => 'Test Thread',
                'body' => 'This is a test thread content',
            ])
            ->assertCreated();
    }
}



