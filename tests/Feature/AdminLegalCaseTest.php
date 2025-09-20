<?php

namespace Tests\Feature;

use App\Models\CaseCategory;
use App\Models\LegalCase;
use App\Models\Provider;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLegalCaseTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $user;
    protected $provider;
    protected $category;
    protected $legalCase;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);
        
        $providerUser = User::factory()->create(['role' => 'provider']);
        $this->provider = Provider::factory()->create([
            'user_id' => $providerUser->id,
            'is_verified' => true,
            'is_active' => true
        ]);
        
        $this->category = CaseCategory::create([
            'name' => 'Perdata',
            'description' => 'Kasus hukum perdata',
            'is_active' => true,
            'sort_order' => 1
        ]);

        $this->legalCase = LegalCase::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'case_number' => 'CASE-20250920100000-1',
            'title' => 'Test Case',
            'description' => 'Test description',
            'status' => 'submitted',
            'priority' => 'medium',
            'contact_method' => 'email',
            'contact_info' => 'test@example.com',
            'payment_status' => 'free',
            'progress' => 10
        ]);
    }

    public function test_admin_can_get_legal_cases_dashboard()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/legal-cases/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stats' => [
                    'total_cases',
                    'pending_review',
                    'pending_payment',
                    'assigned_cases',
                    'in_progress',
                    'completed',
                    'rejected'
                ],
                'recent_cases'
            ]);
    }

    public function test_admin_can_list_legal_cases()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/legal-cases');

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
    }

    public function test_admin_can_filter_legal_cases_by_status()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/legal-cases?status=submitted');

        $response->assertStatus(200);
        
        $cases = $response->json('cases');
        foreach ($cases as $case) {
            $this->assertEquals('submitted', $case['status']);
        }
    }

    public function test_admin_can_show_legal_case()
    {
        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/legal-cases/{$this->legalCase->id}");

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
                    'user',
                    'category'
                ]
            ]);
    }

    public function test_admin_can_escalate_case()
    {
        $escalateData = [
            'service_fee' => 500000,
            'admin_notes' => 'Kasus memerlukan penanganan khusus'
        ];

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/escalate", $escalateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'case' => [
                    'id',
                    'status',
                    'service_fee',
                    'payment_status'
                ]
            ]);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->legalCase->id,
            'status' => 'pending_payment',
            'service_fee' => 500000,
            'payment_status' => 'pending'
        ]);

        $this->assertDatabaseHas('transactions', [
            'legal_case_id' => $this->legalCase->id,
            'amount' => 500000,
            'type' => 'legal_case',
            'status' => 'pending'
        ]);
    }

    public function test_admin_can_assign_case_to_provider()
    {
        // First escalate the case
        $this->legalCase->update([
            'status' => 'pending_payment',
            'service_fee' => 500000,
            'payment_status' => 'paid'
        ]);

        $assignData = [
            'provider_id' => $this->provider->id,
            'admin_notes' => 'Ditugaskan ke advokat spesialis perdata'
        ];

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/assign", $assignData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'case' => [
                    'id',
                    'provider_id',
                    'status',
                    'assigned_at'
                ]
            ]);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->legalCase->id,
            'provider_id' => $this->provider->id,
            'status' => 'assigned'
        ]);
    }

    public function test_admin_cannot_assign_unpaid_case()
    {
        $assignData = [
            'provider_id' => $this->provider->id,
            'admin_notes' => 'Ditugaskan ke advokat'
        ];

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/assign", $assignData);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Kasus belum dibayar. Tidak dapat ditugaskan ke advokat.'
            ]);
    }

    public function test_admin_can_reject_case()
    {
        $rejectData = [
            'admin_notes' => 'Kasus tidak memenuhi syarat'
        ];

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/reject", $rejectData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'case' => [
                    'id',
                    'status',
                    'admin_notes'
                ]
            ]);

        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->legalCase->id,
            'status' => 'rejected'
        ]);
    }

    public function test_admin_can_get_available_providers()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/legal-cases/providers/available');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'providers' => [
                    '*' => [
                        'id',
                        'name',
                        'specialization',
                        'experience_years',
                        'active_cases'
                    ]
                ]
            ]);
    }

    public function test_non_admin_cannot_access_admin_endpoints()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/admin/legal-cases/dashboard');

        $response->assertStatus(403);
    }

    public function test_escalate_validation()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/escalate", [
                'service_fee' => 'invalid_amount'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['service_fee']);
    }

    public function test_assign_validation()
    {
        $this->legalCase->update([
            'status' => 'pending_payment',
            'service_fee' => 500000,
            'payment_status' => 'paid'
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/assign", [
                'provider_id' => 999999 // Non-existent provider
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['provider_id']);
    }

    public function test_reject_validation()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/admin/legal-cases/{$this->legalCase->id}/reject", [
                // Missing admin_notes
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['admin_notes']);
    }
}