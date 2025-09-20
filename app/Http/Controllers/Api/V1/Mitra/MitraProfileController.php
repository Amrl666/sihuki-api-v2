<?php

namespace App\Http\Controllers\Api\V1\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use Illuminate\Http\Request;

class MitraProfileController extends Controller
{
    public function show(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        return $provider->load('user');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'sometimes|string|max:255',
            'specialization' => 'sometimes|string|max:255',
            'price_per_session' => 'sometimes|integer|min:0',
            'bio' => 'sometimes|string|nullable',
        ]);
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        $provider->update($data);
        return $provider->fresh('user');
    }

    public function goOnline(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        $provider->update(['is_online' => true]);
        return response()->json(['is_online' => true]);
    }

    public function goOffline(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        $provider->update(['is_online' => false]);
        return response()->json(['is_online' => false]);
    }
}




