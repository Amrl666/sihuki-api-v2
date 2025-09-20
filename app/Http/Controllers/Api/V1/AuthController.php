<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['sometimes', 'in:user,provider,admin'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'] ?? 'user',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'greeting' => 'Selamat datang, ' . $user->name,
            ],
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials)) {
            return response()->json(['message' => 'Kredensial tidak valid'], 422);
        }

        /** @var User $user */
        $user = Auth::user();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'greeting' => 'Selamat datang, ' . $user->name,
            ],
        ]);
    }

    public function loginWithGoogle(Request $request)
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        // Verify via Google tokeninfo endpoint
        $resp = Http::get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $validated['id_token'],
        ]);
        if (!$resp->ok()) {
            return response()->json(['message' => 'Token Google tidak valid'], 422);
        }
        $payload = $resp->json();
        $aud = $payload['aud'] ?? null;
        $clientId = (string) config('services.google.client_id');
        if ($clientId && $aud !== $clientId) {
            return response()->json(['message' => 'Audience tidak cocok'], 422);
        }

        $googleEmail = $payload['email'] ?? null;
        $googleName = $payload['name'] ?? ($payload['given_name'] ?? 'Pengguna Google');
        if (!$googleEmail) {
            return response()->json(['message' => 'Email Google tidak tersedia'], 422);
        }

        $user = User::firstOrCreate(
            ['email' => $googleEmail],
            ['name' => $googleName, 'password' => Hash::make(str()->random(16)), 'role' => 'user']
        );

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'greeting' => 'Selamat datang, ' . $user->name,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'greeting' => 'Selamat datang, ' . $user->name,
            ],
        ]);
    }
}


