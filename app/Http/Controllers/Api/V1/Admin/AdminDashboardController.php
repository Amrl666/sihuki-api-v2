<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Provider;
use App\Models\Consultation;
use App\Models\Transaction;

class AdminDashboardController extends Controller
{
    public function stats()
    {
        return response()->json([
            'users_total' => User::count(),
            'providers_total' => Provider::count(),
            'providers_pending' => Provider::where('status', 'pending')->count(),
            'consultations_total' => Consultation::count(),
            'consultations_in_progress' => Consultation::where('status', 'in_progress')->count(),
            'revenue_total' => (int) Transaction::where('status', 'paid')->sum('amount'),
        ]);
    }
}




