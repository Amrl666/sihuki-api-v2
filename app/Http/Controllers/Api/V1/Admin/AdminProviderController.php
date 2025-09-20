<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use Illuminate\Support\Facades\DB;

class AdminProviderController extends Controller
{
    public function pending()
    {
        return Provider::with('user')->where('status', 'pending')->orderBy('id')->paginate(20);
    }

    public function show(Provider $provider)
    {
        return $provider->load('user');
    }

    public function approve(Provider $provider)
    {
        if ($provider->status === 'approved') {
            return response()->json(['message' => 'Already approved'], 200);
        }
        DB::transaction(function () use ($provider) {
            $provider->update(['status' => 'approved']);
            $user = $provider->user;
            if ($user) {
                $user->update(['role' => 'provider']);
            }
        });
        return response()->json(['approved' => true]);
    }

    public function reject(Provider $provider)
    {
        $provider->update(['status' => 'rejected']);
        return response()->json(['rejected' => true]);
    }
}




