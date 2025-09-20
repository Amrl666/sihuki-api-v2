<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\LegalCaseResource;
use App\Models\LegalCase;
use App\Models\Provider;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminLegalCaseController extends Controller
{
    public function index(Request $request)
    {
        $query = LegalCase::with(['user', 'category', 'provider']);
        
        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        
        // Filter by payment status
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status'));
        }
        
        // Filter by priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }
        
        $cases = $query->orderByDesc('created_at')->paginate(20);
        
        return response()->json([
            'cases' => LegalCaseResource::collection($cases),
            'pagination' => [
                'current_page' => $cases->currentPage(),
                'last_page' => $cases->lastPage(),
                'per_page' => $cases->perPage(),
                'total' => $cases->total(),
            ]
        ]);
    }

    public function show(LegalCase $case)
    {
        $case->load(['user', 'category', 'provider', 'transactions']);
        
        return response()->json([
            'case' => new LegalCaseResource($case)
        ]);
    }

    public function escalate(Request $request, LegalCase $case)
    {
        $validated = $request->validate([
            'service_fee' => ['required', 'numeric', 'min:0'],
            'admin_notes' => ['sometimes', 'string'],
        ]);

        DB::transaction(function () use ($case, $validated) {
            // Update case status and fee
            $case->update([
                'status' => 'pending_payment',
                'service_fee' => $validated['service_fee'],
                'payment_status' => 'pending',
                'admin_notes' => $validated['admin_notes'] ?? null,
            ]);

            // Create payment transaction
            Transaction::create([
                'user_id' => $case->user_id,
                'legal_case_id' => $case->id,
                'amount' => $validated['service_fee'],
                'type' => 'legal_case',
                'status' => 'pending',
                'payment_method' => 'bank_transfer', // Default payment method
                'gateway_ref' => 'ESCALATE-' . now()->format('YmdHis') . '-' . $case->id,
                'meta' => [
                    'description' => "Pembayaran untuk kasus hukum: {$case->title}",
                    'escalated_by_admin' => true,
                ],
            ]);

            // TODO: Send notification to user about payment requirement
            // This would integrate with notification system
        });

        return response()->json([
            'message' => 'Kasus berhasil dieskalasi. Pengguna akan menerima notifikasi untuk pembayaran.',
            'case' => new LegalCaseResource($case->fresh())
        ]);
    }

    public function assign(Request $request, LegalCase $case)
    {
        $validated = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'admin_notes' => ['sometimes', 'string'],
        ]);

        // Verify case is paid
        if ($case->payment_status !== 'paid') {
            return response()->json([
                'message' => 'Kasus belum dibayar. Tidak dapat ditugaskan ke advokat.'
            ], 400);
        }

        $provider = Provider::findOrFail($validated['provider_id']);
        
        DB::transaction(function () use ($case, $provider, $validated) {
            $case->update([
                'provider_id' => $provider->id,
                'status' => 'assigned',
                'assigned_at' => now(),
                'admin_notes' => $validated['admin_notes'] ?? $case->admin_notes,
            ]);

            // TODO: Send notification to provider about new assignment
            // This would integrate with notification system
        });

        return response()->json([
            'message' => "Kasus berhasil ditugaskan ke {$provider->name}",
            'case' => new LegalCaseResource($case->fresh())
        ]);
    }

    public function reject(Request $request, LegalCase $case)
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string'],
        ]);

        $case->update([
            'status' => 'rejected',
            'admin_notes' => $validated['admin_notes'],
        ]);

        // TODO: Send notification to user about rejection
        // This would integrate with notification system

        return response()->json([
            'message' => 'Kasus ditolak',
            'case' => new LegalCaseResource($case->fresh())
        ]);
    }

    public function getAvailableProviders()
    {
        $providers = Provider::where('is_verified', true)
            ->where('is_active', true)
            ->with(['user'])
            ->get(['id', 'user_id', 'specialization', 'experience_years'])
            ->map(function ($provider) {
                return [
                    'id' => $provider->id,
                    'name' => $provider->user->name,
                    'specialization' => $provider->specialization,
                    'experience_years' => $provider->experience_years,
                    'active_cases' => LegalCase::where('provider_id', $provider->id)
                        ->whereIn('status', ['assigned', 'in_progress'])
                        ->count(),
                ];
            });

        return response()->json([
            'providers' => $providers
        ]);
    }

    public function dashboard()
    {
        $stats = [
            'total_cases' => LegalCase::count(),
            'pending_review' => LegalCase::where('status', 'submitted')->count(),
            'pending_payment' => LegalCase::where('status', 'pending_payment')->count(),
            'assigned_cases' => LegalCase::where('status', 'assigned')->count(),
            'in_progress' => LegalCase::where('status', 'in_progress')->count(),
            'completed' => LegalCase::where('status', 'completed')->count(),
            'rejected' => LegalCase::where('status', 'rejected')->count(),
        ];

        $recentCases = LegalCase::with(['user', 'category'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'stats' => $stats,
            'recent_cases' => LegalCaseResource::collection($recentCases)
        ]);
    }
}
