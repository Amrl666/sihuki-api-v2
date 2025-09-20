<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Consultation;
use App\Models\DocumentTemplate;
use App\Models\ForumPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApiEnhancedTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => now()
        ]);
    }

    public function test_can_get_articles_with_trending_filter()
    {
        // Create articles with different view counts
        Article::factory()->create([
            'title' => 'Trending Article 1',
            'view_count' => 150,
            'published_at' => now()->subDays(3)
        ]);

        Article::factory()->create([
            'title' => 'Trending Article 2',
            'view_count' => 200,
            'published_at' => now()->subDays(5)
        ]);

        Article::factory()->create([
            'title' => 'Old Article',
            'view_count' => 300,
            'published_at' => now()->subDays(10) // Too old for trending
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/articles?trending=true');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'view_count',
                        'published_at'
                    ]
                ]
            ]);

        // Should only return articles from last 7 days
        $articles = $response->json('data');
        $this->assertCount(2, $articles);
    }

    public function test_can_get_articles_without_trending_filter()
    {
        Article::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/articles');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'view_count'
                    ]
                ]
            ]);
    }

    public function test_profile_returns_enhanced_badges()
    {
        // Create some activity to trigger badges
        Consultation::factory()->count(6)->create(['user_id' => $this->user->id]);
        ForumPost::factory()->count(12)->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'status_badges'
                ],
                'stats'
            ]);

        $user = $response->json('user');
        $this->assertContains('VERIFIED', $user['status_badges']);
        $this->assertContains('ACTIVE_USER', $user['status_badges']);
        $this->assertContains('COMMUNITY_HELPER', $user['status_badges']);
    }

    public function test_power_user_badge()
    {
        // Create 25 consultations to trigger POWER_USER badge
        Consultation::factory()->count(25)->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile');

        $response->assertStatus(200);

        $user = $response->json('user');
        $this->assertContains('POWER_USER', $user['status_badges']);
    }

    public function test_pro_user_badge_for_admin()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/profile');

        $response->assertStatus(200);

        $user = $response->json('user');
        $this->assertContains('PRO_USER', $user['status_badges']);
    }

    public function test_pro_user_badge_for_provider()
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $response = $this->actingAs($provider)
            ->getJson('/api/v1/profile');

        $response->assertStatus(200);

        $user = $response->json('user');
        $this->assertContains('PRO_USER', $user['status_badges']);
    }

    public function test_no_badges_for_new_user()
    {
        $newUser = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => null
        ]);

        $response = $this->actingAs($newUser)
            ->getJson('/api/v1/profile');

        $response->assertStatus(200);

        $user = $response->json('user');
        $this->assertEmpty($user['status_badges']);
    }

    public function test_can_get_downloaded_templates()
    {
        // Create some templates
        DocumentTemplate::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile/downloaded-templates');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'downloaded_templates' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'downloaded_at',
                        'file_size'
                    ]
                ]
            ]);
    }

    public function test_downloaded_templates_returns_empty_for_new_user()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile/downloaded-templates');

        $response->assertStatus(200);

        $templates = $response->json('downloaded_templates');
        $this->assertEmpty($templates);
    }

    public function test_profile_stats_includes_legal_cases()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stats' => [
                    'consultations',
                    'articles_read',
                    'forum_posts',
                    'legal_cases'
                ]
            ]);
    }

    public function test_articles_include_view_count()
    {
        Article::factory()->create([
            'title' => 'Test Article',
            'view_count' => 42
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/articles');

        $response->assertStatus(200);

        $articles = $response->json('data');
        $this->assertArrayHasKey('view_count', $articles[0]);
        $this->assertEquals(42, $articles[0]['view_count']);
    }

    public function test_trending_articles_ordered_by_view_count()
    {
        Article::factory()->create([
            'title' => 'Low Views',
            'view_count' => 50,
            'published_at' => now()->subDays(2)
        ]);

        Article::factory()->create([
            'title' => 'High Views',
            'view_count' => 200,
            'published_at' => now()->subDays(1)
        ]);

        Article::factory()->create([
            'title' => 'Medium Views',
            'view_count' => 100,
            'published_at' => now()->subDays(3)
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/articles?trending=true');

        $response->assertStatus(200);

        $articles = $response->json('data');
        $this->assertCount(3, $articles);
        
        // Should be ordered by view_count desc
        $this->assertEquals(200, $articles[0]['view_count']);
        $this->assertEquals(100, $articles[1]['view_count']);
        $this->assertEquals(50, $articles[2]['view_count']);
    }

    public function test_unauthorized_access_returns_401()
    {
        $response = $this->getJson('/api/v1/profile');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/articles');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/profile/downloaded-templates');
        $response->assertStatus(401);
    }

    public function test_badge_calculation_edge_cases()
    {
        // Test exactly 5 consultations (should get ACTIVE_USER)
        Consultation::factory()->count(5)->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile');

        $user = $response->json('user');
        $this->assertContains('ACTIVE_USER', $user['status_badges']);

        // Test exactly 10 forum posts (should get COMMUNITY_HELPER)
        ForumPost::factory()->count(10)->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/profile');

        $user = $response->json('user');
        $this->assertContains('COMMUNITY_HELPER', $user['status_badges']);
    }
}