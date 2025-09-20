<?php

namespace Tests\Feature;

use App\Models\CaseCategory;
use App\Models\LegalCase;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraLegalCaseTest extends TestCase
{
    use RefreshDatabase;

    protected $providerUser;
    protected $provider;
    protected $user;
    protected $category;
    protected $assignedCase;
    protected $unassignedCase;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->providerUser = User::factory()->create(['role' => 'provider']);
        $this->provider = Provider::factory()->create([
            'user_id' => $this->providerUser->id,
            'is_verified' => true,
            'is_active' => true
        ]);
        
        $this->user = User::factory()->create(['role' => 'user']);
        
        $this->category = CaseCategory::create([
            'name' => 'Perdata',
            'description' => 'Kasus hukum perdata',
            'is_active' => true,
            'sort_order' => 1
        ]);

        // Create assigned case (paid and assigned to provider)
        $this->assignedCase = LegalCase::create([
            'user_id' => $this->user->id,
            'provider_id' => $this->provider->id,
            'category_id' => $this->category->id,
            'case_number' => 'CASE-20250920100000-1',
            'title' => 'Assigned Case',
            'description' => 'Assigned case description',
            'status' => 'assigned',
            'priority' => 'high',
            'contact_method' => 'email',
            'contact_info' => 'test@example.com',
            'payment_status' => 'paid',
            'progress' => 20,
            'assigned_at' => now()
        ]);

        // Create unassigned case (free submission)
        $this->unassignedCase = LegalCase::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'case_number' => 'CASE-20250920100000-2',
            'title' => 'Unassigned Case',
            'description' => 'Unassigned case description',
            'status' => 'submitted',
            'priority' => 'medium',
            'contact_method' => 'email',
            'contact_info' => 'test@example.com',
            'payment_status' => 'free',
            'progress' => 10
        ]);
    }

    public function test_provider_can_get_cases_dashboard()
    {
        $response = $this->actingAs($this->providerUser)
            ->getJson('/api/v1/mitra/cases/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stats' => [
                    'total_assigned',
                    'in_progress',
                    'completed',
                    'pending_review'
                ],
                'recent_cases'
            ]);

        // Should only show assigned cases
        $stats = $response->json('stats');
        $this->assertEquals(1, $stats['total_assigned']);
    }

    public function test_provider_can_list_assigned_cases()
    {
        $response = $this->actingAs($this->providerUser)
            ->getJson('/api/v1/mitra/cases');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'cases' => [
                    '*' => [
                        'id',
                        'case_number',
                        'title',
                        'status',
                        'priority',
                        'payment_status',
                        'user',
                        'category'
                    ]
                ],
                'pagination'
            ]);

        // Should only show assigned cases
        $cases = $response->json('cases');
        $this->assertCount(1, $cases);
        $this->assertEquals($this->assignedCase->id, $cases[0]['id']);
    }

    public function test_provider_can_filter_cases_by_status()
    {
        $response = $this->actingAs($this->providerUser)
            ->getJson('/api/v1/mitra/cases?status=assigned');

        $response->assertStatus(200);
        
        $cases = $response->json('cases');
        foreach ($cases as $case) {
            $this->assertEquals('assigned', $case['status']);
        }
    }

    public function test_provider_can_show_assigned_case()
    {
        $response = $this->actingAs($this->providerUser)
            ->getJson("/api/v1/mitra/cases/{$this->assignedCase->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'case' => [
                    'id',
                    'case_number',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'contact_method',
                    'contact_info',
                    'payment_status',
                    'progress',
                    'user',
                    'category'
                ]
            ]);
    }

    public function test_provider_cannot_show_unassigned_case()
    {
        $response = $this->actingAs($this->providerUser)
            ->getJson("/api/v1/mitra/cases/{$this->unassignedCase->id}");

        $response->assertStatus(403);
    }

    public function test_provider_can_update_case_progress()
    {
        $progressData = [
            'progress' => 75,
            'status' => 'in_progress',
            'notes' => 'Dokumen telah disiapkan, menunggu persetujuan klien'
        ];

        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", $progressData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'case' => [
                    'id',
                    'progress',
                    'status',
                    'provider_notes'
                ]
            ]);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->assignedCase->id,
            'progress' => 75,
            'status' => 'in_progress'
        ]);
    }

    public function test_provider_can_complete_case()
    {
        $progressData = [
            'progress' => 100,
            'status' => 'completed',
            'notes' => 'Kasus telah selesai ditangani'
        ];

        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", $progressData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->assignedCase->id,
            'progress' => 100,
            'status' => 'completed'
        ]);

        // Should set completed_at timestamp
        $case = LegalCase::find($this->assignedCase->id);
        $this->assertNotNull($case->completed_at);
    }

    public function test_provider_cannot_update_unassigned_case()
    {
        $progressData = [
            'progress' => 50,
            'status' => 'in_progress'
        ];

        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->unassignedCase->id}/progress", $progressData);

        $response->assertStatus(403);
    }

    public function test_progress_validation()
    {
        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", [
                'progress' => 150, // Invalid: > 100
                'status' => 'invalid_status'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['progress', 'status']);
    }

    public function test_progress_must_be_integer()
    {
        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", [
                'progress' => 'not_a_number'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['progress']);
    }

    public function test_progress_must_be_positive()
    {
        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", [
                'progress' => -10
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['progress']);
    }

    public function test_non_provider_cannot_access_mitra_endpoints()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/mitra/cases/dashboard');

        $response->assertStatus(403);
    }

    public function test_provider_cannot_access_other_provider_cases()
    {
        $otherProviderUser = User::factory()->create(['role' => 'provider']);
        $otherProvider = Provider::factory()->create([
            'user_id' => $otherProviderUser->id,
            'is_verified' => true,
            'is_active' => true
        ]);

        $otherCase = LegalCase::create([
            'user_id' => $this->user->id,
            'provider_id' => $otherProvider->id,
            'category_id' => $this->category->id,
            'case_number' => 'CASE-20250920100000-3',
            'title' => 'Other Provider Case',
            'description' => 'Other provider case description',
            'status' => 'assigned',
            'priority' => 'medium',
            'contact_method' => 'email',
            'contact_info' => 'test@example.com',
            'payment_status' => 'paid',
            'progress' => 30,
            'assigned_at' => now()
        ]);

        $response = $this->actingAs($this->providerUser)
            ->getJson("/api/v1/mitra/cases/{$otherCase->id}");

        $response->assertStatus(403);
    }

    public function test_provider_can_update_only_progress()
    {
        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", [
                'progress' => 60
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->assignedCase->id,
            'progress' => 60
        ]);
    }

    public function test_provider_can_add_notes_without_changing_status()
    {
        $response = $this->actingAs($this->providerUser)
            ->patchJson("/api/v1/mitra/cases/{$this->assignedCase->id}/progress", [
                'progress' => 40,
                'notes' => 'Sedang mengumpulkan dokumen pendukung'
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->assignedCase->id,
            'progress' => 40,
            'provider_notes' => 'Sedang mengumpulkan dokumen pendukung'
        ]);
    }
}