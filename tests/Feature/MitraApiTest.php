<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Provider;
use App\Models\ProviderSchedule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function actingAsProvider()
    {
        $user = User::factory()->create(['role' => 'provider', 'is_active' => true]);
        Provider::factory()->create(['user_id' => $user->id, 'status' => 'approved']);
        return $this->actingAs($user);
    }

    public function test_mitra_middleware_blocks_non_provider(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)
            ->getJson('/api/v1/mitra/profile')
            ->assertStatus(403);
    }

    public function test_profile_and_availability(): void
    {
        $this->actingAsProvider();
        $this->getJson('/api/v1/mitra/profile')->assertOk();
        $this->patchJson('/api/v1/mitra/profile', [
            'full_name' => 'Nama Update',
            'price_per_session' => 60000,
        ])->assertOk()->assertJson(['full_name' => 'Nama Update']);
        $this->postJson('/api/v1/mitra/availability/online')->assertOk()->assertJson(['is_online' => true]);
        $this->postJson('/api/v1/mitra/availability/offline')->assertOk()->assertJson(['is_online' => false]);
    }

    public function test_schedule_crud(): void
    {
        $this->actingAsProvider();
        $create = $this->postJson('/api/v1/mitra/schedule', [
            'day_of_week' => 'mon',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ])->assertCreated()->json();
        $id = $create['id'];
        $this->getJson('/api/v1/mitra/schedule')->assertOk();
        $this->patchJson('/api/v1/mitra/schedule/'.$id, ['end_time' => '12:00'])->assertOk();
        $this->deleteJson('/api/v1/mitra/schedule/'.$id)->assertOk()->assertJson(['deleted' => true]);
    }

    public function test_consultation_flow_accept_decline_complete(): void
    {
        $this->actingAsProvider();
        $provider = Provider::whereHas('user', function ($q) { $q->where('role', 'provider'); })->latest('id')->first();
        $user = User::factory()->create();
        $consultation = Consultation::create([
            'user_id' => $user->id,
            'provider_id' => $provider->id,
            'category_id' => null,
            'status' => 'paid',
        ]);
        Transaction::create([
            'consultation_id' => $consultation->id,
            'payment_method' => 'bank_bca',
            'amount' => 50000,
            'status' => 'paid',
        ]);

        $this->getJson('/api/v1/mitra/consultations/new')->assertOk();
        $this->postJson('/api/v1/mitra/consultations/'.$consultation->id.'/accept')->assertOk();
        $consultation->refresh();
        $this->assertSame('in_progress', $consultation->status);
        $this->postJson('/api/v1/mitra/consultations/'.$consultation->id.'/complete')->assertOk();
        $consultation->refresh();
        $this->assertSame('completed', $consultation->status);
    }

    public function test_finance_summary(): void
    {
        $this->actingAsProvider();
        $this->getJson('/api/v1/mitra/finance/summary')->assertOk()->assertJsonStructure(['total_revenue','paid_transactions']);
    }
}


