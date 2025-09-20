<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_categories(): void
    {
        Category::factory()->create(['name' => 'Perizinan Usaha']);
        
        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_can_list_providers(): void
    {
        Provider::factory()->create(['full_name' => 'Dr. John Doe']);
        
        $this->getJson('/api/v1/providers')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_can_create_consultation(): void
    {
        $user = User::factory()->create();
        $provider = Provider::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/consultations', [
                'provider_id' => $provider->id,
            ])
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'status',
                    'provider_id',
                    'user_id',
                    'created_at'
                ]
            ])
            ->assertJsonPath('data.status', 'pending_payment');
    }

    public function test_can_list_user_consultations(): void
    {
        $user = User::factory()->create();
        $provider = Provider::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/consultations')
            ->assertOk();
    }

    public function test_can_list_active_consultations(): void
    {
        $user = User::factory()->create();
        $provider = Provider::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/consultations/active')
            ->assertOk();
    }
}
