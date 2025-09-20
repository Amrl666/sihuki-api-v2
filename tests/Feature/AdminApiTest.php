<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\DocumentTemplate;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function actingAsAdmin()
    {
        $admin = User::firstOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin', 'password' => 'admin12345', 'role' => 'admin', 'is_active' => true,
        ]);
        return $this->actingAs($admin);
    }

    public function test_admin_middleware_blocks_non_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)
            ->getJson('/api/v1/admin/dashboard/stats')
            ->assertStatus(403);
    }

    public function test_admin_dashboard_stats(): void
    {
        $this->actingAsAdmin()
            ->getJson('/api/v1/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonStructure(['users_total','providers_total','providers_pending','consultations_total','consultations_in_progress','revenue_total']);
    }

    public function test_admin_articles_crud(): void
    {
        $this->actingAsAdmin();
        $create = $this->postJson('/api/v1/admin/content/articles', [
            'title' => 'Artikel Baru','content' => 'Konten','type' => 'article'
        ])->assertCreated()->json();
        $id = $create['id'];

        $this->getJson('/api/v1/admin/content/articles/'.$id)->assertOk()->assertJson(['title' => 'Artikel Baru']);
        $this->patchJson('/api/v1/admin/content/articles/'.$id, ['title' => 'Artikel Edit'])
            ->assertOk()->assertJson(['title' => 'Artikel Edit']);
        $this->deleteJson('/api/v1/admin/content/articles/'.$id)->assertOk()->assertJson(['deleted' => true]);
    }

    public function test_admin_templates_crud(): void
    {
        $this->actingAsAdmin();
        $create = $this->postJson('/api/v1/admin/content/templates', [
            'title' => 'Template Baru','file_path' => 'templates/baru.pdf'
        ])->assertCreated()->json();
        $id = $create['id'];

        $this->getJson('/api/v1/admin/content/templates/'.$id)->assertOk()->assertJson(['title' => 'Template Baru']);
        $this->patchJson('/api/v1/admin/content/templates/'.$id, ['title' => 'Template Edit'])
            ->assertOk()->assertJson(['title' => 'Template Edit']);
        $this->deleteJson('/api/v1/admin/content/templates/'.$id)->assertOk()->assertJson(['deleted' => true]);
    }

    public function test_provider_verification_flow(): void
    {
        $this->actingAsAdmin();
        $provider = Provider::factory()->create();
        $this->getJson('/api/v1/admin/providers/pending')->assertOk();
        $this->postJson('/api/v1/admin/providers/'.$provider->id.'/approve')->assertOk();
        $provider->refresh();
        $this->assertSame('approved', $provider->status);
        $this->assertSame('provider', $provider->user->role);
        $this->postJson('/api/v1/admin/providers/'.$provider->id.'/reject')->assertOk();
        $provider->refresh();
        $this->assertSame('rejected', $provider->status);
    }

    public function test_user_enable_disable_and_forum_deletion(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create(['is_active' => true]);
        $this->patchJson('/api/v1/admin/users/'.$user->id.'/disable')->assertOk();
        $this->assertFalse($user->fresh()->is_active);
        $this->patchJson('/api/v1/admin/users/'.$user->id.'/enable')->assertOk();
        $this->assertTrue($user->fresh()->is_active);

        $thread = ForumThread::create(['user_id' => $user->id, 'title' => 't', 'body' => 'b', 'likes' => 0, 'views' => 0]);
        $post = ForumPost::create(['thread_id' => $thread->id, 'user_id' => $user->id, 'body' => 'p', 'likes' => 0]);
        // Delete post before deleting parent thread to avoid cascade side-effect 404
        $this->deleteJson('/api/v1/admin/forum/posts/'.$post->id)->assertOk();
        $this->deleteJson('/api/v1/admin/forum/threads/'.$thread->id)->assertOk();
    }
}


