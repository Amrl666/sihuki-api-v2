<?php

namespace App\Http\Controllers\Api\V1\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Resources\LegalCaseResource;
use App\Models\LegalCase;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MitraLegalCaseController extends Controller
{
    public function index(Request $request)
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        
        $query = LegalCase::with(['user', 'category'])
            ->where('provider_id', $provider->id)
            ->where('payment_status', 'paid'); // Only show paid cases
        
        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        
        // Filter by priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }
        
        $cases = $query->orderByDesc('assigned_at')
            ->orderByDesc('created_at')
            ->paginate(20);
        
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
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        
        // Ensure this case is assigned to the current provider
        if ($case->provider_id !== $provider->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        
        $case->load(['user', 'category', 'transactions']);
        
        return response()->json([
            'case' => new LegalCaseResource($case)
        ]);
    }

    public function updateProgress(Request $request, LegalCase $case)
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        
        // Ensure this case is assigned to the current provider
        if ($case->provider_id !== $provider->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        
        $validated = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['sometimes', 'in:assigned,in_progress,completed,on_hold'],
            'notes' => ['sometimes', 'string'],
        ]);
        
        $updateData = [
            'progress' => $validated['progress'],
        ];
        
        if (isset($validated['status'])) {
            $updateData['status'] = $validated['status'];
            
            // Set completion date if status is completed
            if ($validated['status'] === 'completed') {
                $updateData['completed_at'] = now();
            }
        }
        
        if (isset($validated['notes'])) {
            $updateData['provider_notes'] = $validated['notes'];
        }
        
        $case->update($updateData);
        
        // TODO: Send notification to user about progress update
        // This would integrate with notification system
        
        return response()->json([
            'message' => 'Progress berhasil diperbarui',
            'case' => new LegalCaseResource($case->fresh())
        ]);
    }

    public function dashboard()
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        
        $stats = [
            'total_assigned' => LegalCase::where('provider_id', $provider->id)
                ->where('payment_status', 'paid')
                ->count(),
            'in_progress' => LegalCase::where('provider_id', $provider->id)
                ->where('status', 'in_progress')
                ->where('payment_status', 'paid')
                ->count(),
            'completed' => LegalCase::where('provider_id', $provider->id)
                ->where('status', 'completed')
                ->where('payment_status', 'paid')
                ->count(),
            'pending_review' => LegalCase::where('provider_id', $provider->id)
                ->where('status', 'assigned')
                ->where('payment_status', 'paid')
                ->count(),
        ];
        
        $recentCases = LegalCase::with(['user', 'category'])
            ->where('provider_id', $provider->id)
            ->where('payment_status', 'paid')
            ->orderByDesc('assigned_at')
            ->limit(5)
            ->get();
        
        return response()->json([
            'stats' => $stats,
            'recent_cases' => LegalCaseResource::collection($recentCases)
        ]);
    }
}




