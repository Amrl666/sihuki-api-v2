<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Consultation;
use App\Models\LegalCase;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Midtrans\Config as MidtransConfig;

class PaymentController extends Controller
{
    public function methods()
    {
        return response()->json([
            'methods' => [
                ['code' => 'bank_bca', 'name' => 'Transfer Bank BCA'],
                ['code' => 'bank_mandiri', 'name' => 'Transfer Bank Mandiri'],
                ['code' => 'bank_bri', 'name' => 'Transfer Bank BRI'],
                ['code' => 'dana', 'name' => 'DANA'],
                ['code' => 'gopay', 'name' => 'Gopay'],
                ['code' => 'ovo', 'name' => 'OVO'],
            ],
        ]);
    }

    public function create(Request $request)
    {
        // First check if both are provided
        if ($request->has('consultation_id') && $request->has('legal_case_id')) {
            return response()->json([
                'message' => 'Cannot provide both consultation_id and legal_case_id',
                'errors' => [
                    'consultation_id' => ['Cannot provide both consultation_id and legal_case_id'],
                    'legal_case_id' => ['Cannot provide both consultation_id and legal_case_id']
                ]
            ], 422);
        }

        // Then validate the fields
        $validated = $request->validate([
            'consultation_id' => ['sometimes', 'exists:consultations,id'],
            'legal_case_id' => ['sometimes', 'exists:legal_cases,id'],
            'payment_method' => ['required', 'in:bank_bca,bank_mandiri,bank_bri,dana,gopay,ovo'],
        ]);

        if (!isset($validated['consultation_id']) && !isset($validated['legal_case_id'])) {
            return response()->json([
                'message' => 'Either consultation_id or legal_case_id is required'
            ], 400);
        }

        // Determine if this is for consultation or legal case
        if ($validated['consultation_id'] ?? null) {
            $consultation = Consultation::findOrFail($validated['consultation_id']);
            Gate::authorize('update', $consultation);
            $amount = $consultation->provider->price_per_session;
            $type = 'consultation';
            $referenceId = $consultation->id;
        } elseif ($validated['legal_case_id'] ?? null) {
            $legalCase = LegalCase::findOrFail($validated['legal_case_id']);
            if ($legalCase->user_id !== $request->user()->id) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
            $amount = $legalCase->service_fee;
            $type = 'legal_case';
            $referenceId = $legalCase->id;
        } else {
            return response()->json(['message' => 'Either consultation_id or legal_case_id is required'], 400);
        }

        $orderId = 'ORDER-' . now()->format('YmdHis') . '-' . $referenceId;
        
        $transactionData = [
            'user_id' => $request->user()->id,
            'payment_method' => $validated['payment_method'],
            'amount' => $amount,
            'status' => 'pending',
            'gateway_ref' => $orderId,
            'type' => $type,
            'meta' => [
                'payment_instructions' => 'Silakan lakukan pembayaran sesuai metode yang dipilih.',
            ],
        ];

        if ($type === 'consultation') {
            $transactionData['consultation_id'] = $referenceId;
        } else {
            $transactionData['legal_case_id'] = $referenceId;
        }

        $tx = Transaction::create($transactionData);

        // Optionally create charge via Midtrans Snap API (server-to-server)
        // Only if MIDTRANS_SERVER_KEY is configured
        $serverKey = (string) config('services.midtrans.server_key');
        if (!empty($serverKey)) {
            $payload = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => [
                    'email' => $request->user()->email,
                    'first_name' => $request->user()->name,
                ],
            ];

            $resp = \Illuminate\Support\Facades\Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->post('https://api.sandbox.midtrans.com/v2/charge', [
                    'payment_type' => 'bank_transfer',
                    'transaction_details' => $payload['transaction_details'],
                    'bank_transfer' => [ 'bank' => 'bca' ],
                    'customer_details' => $payload['customer_details'],
                ]);

            if ($resp->ok()) {
                $meta = $tx->meta ?? [];
                $meta['midtrans'] = $resp->json();
                $tx->meta = $meta;
                $tx->save();
            }
        }

        return new TransactionResource($tx);
    }

    public function webhook(Request $request)
    {
        // Midtrans signature verification
        $serverKey = (string) config('services.midtrans.server_key');
        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount');
        $signatureKey = (string) $request->input('signature_key');

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (!hash_equals($expected, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $tx = Transaction::where('gateway_ref', $orderId)->first();
        if (!$tx) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        $transactionStatus = (string) $request->input('transaction_status');
        $mapped = match ($transactionStatus) {
            'capture', 'settlement' => 'paid',
            'deny', 'cancel', 'failure' => 'failed',
            'expire' => 'expired',
            default => 'pending',
        };

        $tx->status = $mapped;
        $tx->save();

        if ($tx->status === 'paid') {
            if ($tx->consultation_id) {
                $tx->consultation->update(['status' => 'paid', 'started_at' => now()]);
            } elseif ($tx->legal_case_id) {
                DB::transaction(function () use ($tx) {
                    $legalCase = $tx->legalCase;
                    $legalCase->update([
                        'payment_status' => 'paid',
                        'status' => 'paid'
                    ]);
                    
                    // TODO: Send notification to admin that payment is confirmed
                    // Admin can now assign the case to a provider
                });
            }
        }

        return response()->json(['ok' => true]);
    }
}


