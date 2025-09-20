<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_consultation_and_transaction_creation(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->actingAs($user);

        $provider = Provider::factory()->create();

        $createConsult = $this->postJson('/api/v1/consultations', [
            'provider_id' => $provider->id,
        ])->assertCreated();

        $consultationId = $createConsult->json('data.id');

        $tx = $this->postJson('/api/v1/payment/transactions', [
            'consultation_id' => $consultationId,
            'payment_method' => 'bank_bca',
        ])->assertCreated();

        $this->assertNotEmpty($tx->json('data.gateway_ref'));
    }
}

