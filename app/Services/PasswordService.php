<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordService
{
    public function change(User $user, string $current, string $new, ?int $keepTokenId = null): void
    {
        if (! Hash::check($current, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini salah.']);
        }

        if (Hash::check($new, $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kata sandi baru harus berbeda dari yang lama.']);
        }

        $user->forceFill(['password' => $new])->save(); // cast 'hashed' men-hash otomatis

        // Cabut token perangkat lain agar sesi lama tidak bisa dipakai lagi
        $user->tokens()
            ->when($keepTokenId, fn ($q) => $q->where('id', '!=', $keepTokenId))
            ->delete();

        AuditLogger::log('password.change', $user, null, null, $user->id);
    }
}
