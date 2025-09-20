<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LegalCaseResource;
use App\Models\LegalCase;
use App\Models\CaseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LegalCaseController extends Controller
{
    public function categories()
    {
        $categories = CaseCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'description']);
        
        return response()->json([
            'categories' => $categories
        ]);
    }

    public function search(Request $request)
    {
        $request->validate(['case_number' => ['required', 'string']]);
        $case = LegalCase::where('case_number', $request->string('case_number'))
            ->first();
        if (!$case) {
            return response()->json(['message' => 'Tidak ditemukan'], 404);
        }
        return new LegalCaseResource($case);
    }

    public function index(Request $request)
    {
        $cases = LegalCase::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')->get();
        return LegalCaseResource::collection($cases);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category_id' => ['required', 'exists:case_categories,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'contact_method' => ['required', 'in:email,phone,whatsapp'],
            'contact_info' => ['required', 'string'],
            'attachments' => ['sometimes', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'], // 10MB max
        ]);

        // Handle file uploads
        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('legal-cases/attachments', 'public');
                $attachments[] = [
                    'filename' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ];
            }
        }

        $case = LegalCase::create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'],
            'case_number' => 'CASE-' . now()->format('YmdHis') . '-' . $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'contact_method' => $validated['contact_method'],
            'contact_info' => $validated['contact_info'],
            'attachments' => $attachments,
            'status' => 'submitted', // Free submission
            'progress' => 10,
            'payment_status' => 'free', // Initial submission is free
        ]);

        return new LegalCaseResource($case);
    }

    public function show(Request $request, LegalCase $case)
    {
        if ($case->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $case->load(['category']);
        return new LegalCaseResource($case);
    }
}



