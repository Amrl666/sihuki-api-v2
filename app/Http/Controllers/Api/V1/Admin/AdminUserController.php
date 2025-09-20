<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class AdminUserController extends Controller
{
    public function disable(User $user)
    {
        $user->update(['is_active' => false]);
        return response()->json(['disabled' => true]);
    }

    public function enable(User $user)
    {
        $user->update(['is_active' => true]);
        return response()->json(['enabled' => true]);
    }
}




