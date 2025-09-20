<?php

namespace App\Http\Controllers\Api\V1\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\ProviderSchedule;
use Illuminate\Http\Request;

class MitraScheduleController extends Controller
{
    public function index(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        return ProviderSchedule::where('provider_id', $provider->id)->orderBy('day_of_week')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'day_of_week' => 'required|string',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        $data['provider_id'] = $provider->id;
        $schedule = ProviderSchedule::create($data);
        return response()->json($schedule, 201);
    }

    public function update(Request $request, ProviderSchedule $schedule)
    {
        $request->validate([
            'day_of_week' => 'sometimes|string',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
        ]);
        $this->authorizeOwnership($request, $schedule);
        $schedule->update($request->only(['day_of_week','start_time','end_time']));
        return $schedule;
    }

    public function destroy(Request $request, ProviderSchedule $schedule)
    {
        $this->authorizeOwnership($request, $schedule);
        $schedule->delete();
        return response()->json(['deleted' => true]);
    }

    private function authorizeOwnership(Request $request, ProviderSchedule $schedule): void
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($schedule->provider_id === $provider->id, 403, 'Forbidden');
    }
}




