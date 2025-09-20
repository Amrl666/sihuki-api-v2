<?php

namespace App\Http\Controllers\Api\V1\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MitraConsultationController extends Controller
{
    public function newRequests(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        return Consultation::where('provider_id', $provider->id)
            ->whereIn('status', ['paid'])
            ->orderBy('id', 'desc')->paginate(20);
    }

    public function active(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        return Consultation::where('provider_id', $provider->id)
            ->where('status', 'in_progress')
            ->orderBy('id', 'desc')->paginate(20);
    }

    public function history(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        return Consultation::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'cancelled'])
            ->orderBy('id', 'desc')->paginate(20);
    }

    public function accept(Request $request, Consultation $consultation)
    {
        $this->authorizeOwnership($request, $consultation);
        if ($consultation->status !== 'paid') {
            return response()->json(['message' => 'Invalid state'], 422);
        }
        $consultation->update([
            'status' => 'in_progress',
            'started_at' => Carbon::now(),
        ]);
        return $consultation;
    }

    public function decline(Request $request, Consultation $consultation)
    {
        $this->authorizeOwnership($request, $consultation);
        if ($consultation->status !== 'paid') {
            return response()->json(['message' => 'Invalid state'], 422);
        }
        $consultation->update(['status' => 'cancelled']);
        return $consultation;
    }

    public function complete(Request $request, Consultation $consultation)
    {
        $this->authorizeOwnership($request, $consultation);
        if ($consultation->status !== 'in_progress') {
            return response()->json(['message' => 'Invalid state'], 422);
        }
        $consultation->update([
            'status' => 'completed',
            'ended_at' => Carbon::now(),
        ]);
        return $consultation;
    }

    private function authorizeOwnership(Request $request, Consultation $consultation): void
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($consultation->provider_id === $provider->id, 403, 'Forbidden');
    }
}




