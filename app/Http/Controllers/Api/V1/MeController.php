<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class MeController extends Controller
{
    public static function present(User $user): array
    {
        $user->loadMissing('role', 'employee');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->name,
            'role_label' => $user->role?->label,
            'position' => $user->employee?->position,
        ];
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json(self::present($request->user()));
    }

    public function password(Request $request, PasswordService $service): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $service->change(
            $request->user(),
            $data['current_password'],
            $data['password'],
            $request->user()->currentAccessToken()?->id
        );

        return response()->json(['message' => 'Kata sandi diperbarui.']);
    }
}
