<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProviderResource;
use App\Http\Resources\ConsultationResource;
use App\Models\Category;
use App\Models\Consultation;
use App\Models\Provider;
use Illuminate\Http\Request;

class ConsultationController extends Controller
{
    public function categories()
    {
        return CategoryResource::collection(Category::query()->orderBy('name')->get());
    }

    public function providers(Request $request)
    {
        $query = Provider::query()->with('user');
        if ($request->filled('q')) {
            $q = $request->string('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('full_name', 'like', "%$q%")
                    ->orWhere('specialization', 'like', "%$q%");
            });
        }
        return ProviderResource::collection($query->orderBy('full_name')->get());
    }

    public function index(Request $request)
    {
        $consultations = Consultation::where('user_id', $request->user()->id)
            ->with(['provider', 'category'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return ConsultationResource::collection($consultations);
    }

    public function active(Request $request)
    {
        $consultations = Consultation::where('user_id', $request->user()->id)
            ->whereIn('status', ['paid', 'in_progress'])
            ->with(['provider', 'category'])
            ->orderByDesc('created_at')
            ->get();

        return ConsultationResource::collection($consultations);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'provider_id' => ['required', 'exists:providers,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ]);

        $consultation = Consultation::create([
            'user_id' => $request->user()->id,
            'provider_id' => $validated['provider_id'],
            'category_id' => $validated['category_id'] ?? null,
            'status' => 'pending_payment',
        ]);

        return new ConsultationResource($consultation);
    }
}


