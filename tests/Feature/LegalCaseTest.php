<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CaseCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_legal_cases(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/cases')
            ->assertOk();
    }

    public function test_can_create_legal_case(): void
    {
        $user = User::factory()->create();
        $category = CaseCategory::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/cases', [
                'title' => 'Test Legal Case',
                'description' => 'Test description for legal case',
                'category_id' => $category->id,
                'priority' => 'medium',
                'contact_method' => 'email',
                'contact_info' => 'test@example.com',
            ])
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'case_number',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'progress',
                    'contact_method',
                    'contact_info',
                    'created_at'
                ]
            ])
            ->assertJsonPath('data.title', 'Test Legal Case');
    }

    public function test_can_search_legal_case(): void
    {
        $user = User::factory()->create();
        
        // First create a case to search for
        $case = \App\Models\LegalCase::create([
            'user_id' => $user->id,
            'case_number' => 'TEST123',
            'title' => 'Test Case',
            'status' => 'submitted',
            'progress' => 10,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/cases/search?case_number=TEST123')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'case_number',
                    'title',
                    'status',
                    'progress',
                    'created_at'
                ]
            ]);
    }
}
