<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PasswordService;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing(['role', 'employee']);

        return view('auth.profile-settings', [
            'user' => $user,
            'whatsapp' => $user->whatsapp ?? $user->employee?->phone,
            'photoUrl' => $user->avatar_path ? Storage::disk('public')->url($user->avatar_path) : null,
        ]);
    }

    public function update(Request $request, PasswordService $passwords): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);
        $requiresCurrentPassword = $request->input('email') !== $user->email || filled($request->input('password'));
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'current_password:web'],
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
        if ($requiresCurrentPassword) {
            array_unshift($rules['current_password'], 'required');
        }

        $data = $request->validate($rules);
        $before = ['name' => $user->name, 'email' => $user->email];

        DB::transaction(function () use ($data, $user, $passwords): void {
            if (filled($data['password'] ?? null)) {
                $passwords->change($user, $data['current_password'], $data['password']);
            }

            $user->forceFill([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
            ])->save();
        });

        AuditLogger::log('profile.updated', $user, $before, [
            'name' => $user->name,
            'email' => $user->email,
            'password_changed' => filled($data['password'] ?? null),
        ]);

        return redirect()->route('profile.edit')->with('status', 'Pengaturan akun berhasil disimpan.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.max' => 'Foto maksimal berukuran 2 MB.',
            'photo.mimes' => 'Foto harus berupa JPG, PNG, atau WEBP.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $oldPath = $user->avatar_path;
        $newPath = $request->file('photo')->store('avatars', 'public');
        if (! is_string($newPath)) {
            throw new RuntimeException('Foto akun gagal disimpan.');
        }

        try {
            $user->forceFill(['avatar_path' => $newPath])->save();
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPath);

            throw $exception;
        }

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        AuditLogger::log('profile.photo_updated', $user, ['avatar_path' => $oldPath], ['avatar_path' => $newPath]);

        return redirect()->route('profile.edit')->with('status', 'Foto akun berhasil diperbarui.');
    }

    public function updateWhatsapp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $phone = filled($data['whatsapp'] ?? null) ? Site::normalizePhone($data['whatsapp']) : null;
        $before = $user->whatsapp ?? $user->employee?->phone;

        DB::transaction(function () use ($user, $phone): void {
            $user->forceFill(['whatsapp' => $phone])->save();
            if ($user->employee) {
                $user->employee->update(['phone' => $phone]);
            }
        });

        AuditLogger::log('profile.whatsapp_updated', $user, ['whatsapp' => $before], ['whatsapp' => $phone]);

        return redirect()->route('profile.edit')->with('status', 'Nomor WhatsApp berhasil diperbarui.');
    }
}
