<?php

namespace App\Http\Controllers\Api\V1\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Provider;
use App\Models\Transaction;
use Illuminate\Http\Request;

class MitraFinanceController extends Controller
{
    public function summary(Request $request)
    {
        $provider = Provider::where('user_id', $request->user()->id)->firstOrFail();
        $consultationIds = Consultation::where('provider_id', $provider->id)->pluck('id');
        $totalRevenue = (int) Transaction::whereIn('consultation_id', $consultationIds)
            ->where('status', 'paid')
            ->sum('amount');
        $paidCount = Transaction::whereIn('consultation_id', $consultationIds)
            ->where('status', 'paid')->count();
        return response()->json([
            'total_revenue' => $totalRevenue,
            'paid_transactions' => $paidCount,
        ]);
    }
}




