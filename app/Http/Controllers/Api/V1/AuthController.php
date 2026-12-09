<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            AuditLogger::log('api.login_failed', null, null, ['email' => $data['email']], $user?->id);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah, atau akun nonaktif.',
            ]);
        }

        $token = $user->createToken($data['device_name'], ['*'], now()->addDays(30));
        $user->forceFill(['last_login_at' => now()])->save();
        AuditLogger::log('api.login', $user, null, ['device' => $data['device_name']], $user->id);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at,
            'user' => MeController::present($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
        AuditLogger::log('api.logout', null, null, null, $request->user()->id);

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
