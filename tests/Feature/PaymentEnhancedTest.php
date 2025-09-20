<?php

namespace Tests\Feature;

use App\Models\CaseCategory;
use App\Models\LegalCase;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentEnhancedTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $category;
    protected $legalCase;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create(['role' => 'user']);
        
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
            'status' => 'pending_payment',
            'priority' => 'medium',
            'contact_method' => 'email',
            'contact_info' => 'test@example.com',
            'service_fee' => 500000,
            'payment_status' => 'pending',
            'progress' => 10
        ]);
    }

    public function test_can_create_payment_for_legal_case()
    {
        $paymentData = [
            'legal_case_id' => $this->legalCase->id,
            'payment_method' => 'bank_bca'
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', $paymentData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'legal_case_id',
                    'payment_method',
                    'amount',
                    'status',
                    'gateway_ref',
                    'type'
                ]
            ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'legal_case_id' => $this->legalCase->id,
            'payment_method' => 'bank_bca',
            'amount' => 500000,
            'type' => 'legal_case',
            'status' => 'pending'
        ]);
    }

    public function test_payment_validation_requires_either_consultation_or_legal_case()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', [
                'payment_method' => 'bank_bca'
                // Missing both consultation_id and legal_case_id
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Either consultation_id or legal_case_id is required'
            ]);
    }

    public function test_payment_validation_prevents_both_consultation_and_legal_case()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', [
                'consultation_id' => 1,
                'legal_case_id' => $this->legalCase->id,
                'payment_method' => 'bank_bca'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['consultation_id', 'legal_case_id']);
    }

    public function test_user_cannot_pay_for_other_user_legal_case()
    {
        $otherUser = User::factory()->create();
        
        $otherCase = LegalCase::create([
            'user_id' => $otherUser->id,
            'category_id' => $this->category->id,
            'case_number' => 'CASE-20250920100000-2',
            'title' => 'Other User Case',
            'description' => 'Other user description',
            'status' => 'pending_payment',
            'service_fee' => 300000,
            'payment_status' => 'pending',
            'progress' => 10
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', [
                'legal_case_id' => $otherCase->id,
                'payment_method' => 'bank_bca'
            ]);

        $response->assertStatus(403);
    }

    public function test_payment_method_validation()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', [
                'legal_case_id' => $this->legalCase->id,
                'payment_method' => 'invalid_method'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);
    }

    public function test_legal_case_must_exist()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', [
                'legal_case_id' => 999999,
                'payment_method' => 'bank_bca'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['legal_case_id']);
    }

    public function test_payment_webhook_updates_legal_case_status()
    {
        // Create a transaction first
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'legal_case_id' => $this->legalCase->id,
            'payment_method' => 'bank_bca',
            'amount' => 500000,
            'status' => 'pending',
            'gateway_ref' => 'ORDER-20250920100000-1',
            'type' => 'legal_case_payment'
        ]);

        // Simulate successful payment webhook
        $webhookData = [
            'order_id' => 'ORDER-20250920100000-1',
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'signature_key' => hash('sha512', 'ORDER-20250920100000-1' . '200' . '500000.00' . config('services.midtrans.server_key', '')),
            'transaction_status' => 'settlement'
        ];

        $response = $this->postJson('/api/v1/payment/webhook', $webhookData);

        $response->assertStatus(200)
            ->assertJson(['ok' => true]);

        // Check transaction status updated
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'paid'
        ]);

        // Check legal case status updated
        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->legalCase->id,
            'payment_status' => 'paid',
            'status' => 'paid'
        ]);
    }

    public function test_payment_webhook_handles_failed_payment()
    {
        // Create a transaction first
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'legal_case_id' => $this->legalCase->id,
            'payment_method' => 'bank_bca',
            'amount' => 500000,
            'status' => 'pending',
            'gateway_ref' => 'ORDER-20250920100000-2',
            'type' => 'legal_case_payment'
        ]);

        // Simulate failed payment webhook
        $webhookData = [
            'order_id' => 'ORDER-20250920100000-2',
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'signature_key' => hash('sha512', 'ORDER-20250920100000-2' . '200' . '500000.00' . config('services.midtrans.server_key', '')),
            'transaction_status' => 'deny'
        ];

        $response = $this->postJson('/api/v1/payment/webhook', $webhookData);

        $response->assertStatus(200)
            ->assertJson(['ok' => true]);

        // Check transaction status updated
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'failed'
        ]);

        // Legal case should remain unchanged
        $this->assertDatabaseHas('legal_cases', [
            'id' => $this->legalCase->id,
            'payment_status' => 'pending',
            'status' => 'pending_payment'
        ]);
    }

    public function test_payment_webhook_invalid_signature()
    {
        $webhookData = [
            'order_id' => 'ORDER-20250920100000-3',
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'signature_key' => 'invalid_signature',
            'transaction_status' => 'settlement'
        ];

        $response = $this->postJson('/api/v1/payment/webhook', $webhookData);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Invalid signature']);
    }

    public function test_payment_webhook_transaction_not_found()
    {
        $webhookData = [
            'order_id' => 'NONEXISTENT-ORDER',
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'signature_key' => hash('sha512', 'NONEXISTENT-ORDER' . '200' . '500000.00' . config('services.midtrans.server_key', '')),
            'transaction_status' => 'settlement'
        ];

        $response = $this->postJson('/api/v1/payment/webhook', $webhookData);

        $response->assertStatus(404)
            ->assertJson(['message' => 'Transaction not found']);
    }

    public function test_payment_webhook_maps_transaction_status_correctly()
    {
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'legal_case_id' => $this->legalCase->id,
            'payment_method' => 'bank_bca',
            'amount' => 500000,
            'status' => 'pending',
            'gateway_ref' => 'ORDER-20250920100000-4',
            'type' => 'legal_case_payment'
        ]);

        $statusMappings = [
            'capture' => 'paid',
            'settlement' => 'paid',
            'deny' => 'failed',
            'cancel' => 'failed',
            'failure' => 'failed',
            'expire' => 'expired',
            'pending' => 'pending'
        ];

        foreach ($statusMappings as $gatewayStatus => $expectedStatus) {
            $webhookData = [
                'order_id' => 'ORDER-20250920100000-4',
                'status_code' => '200',
                'gross_amount' => '500000.00',
                'signature_key' => hash('sha512', 'ORDER-20250920100000-4' . '200' . '500000.00' . config('services.midtrans.server_key', '')),
                'transaction_status' => $gatewayStatus
            ];

            $response = $this->postJson('/api/v1/payment/webhook', $webhookData);
        $response->assertStatus(200);

            $this->assertDatabaseHas('transactions', [
                'id' => $transaction->id,
                'status' => $expectedStatus
            ]);

            // Reset for next iteration
            $transaction->update(['status' => 'pending']);
        }
    }

    public function test_payment_creates_correct_gateway_reference()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/payment/transactions', [
                'legal_case_id' => $this->legalCase->id,
                'payment_method' => 'bank_bca'
            ]);

        $response->assertStatus(201);

        $transaction = Transaction::where('legal_case_id', $this->legalCase->id)->first();
        $this->assertStringStartsWith('ORDER-', $transaction->gateway_ref);
        $this->assertStringContainsString($this->legalCase->id, $transaction->gateway_ref);
    }

    public function test_unauthorized_payment_creation()
    {
        $response = $this->postJson('/api/v1/payment/transactions', [
            'legal_case_id' => $this->legalCase->id,
            'payment_method' => 'bank_bca'
        ]);

        $response->assertStatus(401);
    }
}