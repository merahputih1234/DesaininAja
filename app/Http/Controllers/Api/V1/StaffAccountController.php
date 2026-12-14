<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Site;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffAccountController extends Controller
{
    private const ALLOWED_ROLES = ['karyawan', 'bendahara'];

    public function index(Request $request): LengthAwarePaginator
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = $request->query('role');
        if (! is_string($roleFilter) || ! in_array($roleFilter, self::ALLOWED_ROLES, true)) {
            $roleFilter = null;
        }

        return User::query()
            ->with(['role:id,name,label', 'employee:user_id,position,phone'])
            ->whereHas('role', fn ($query) => $query->whereIn('name', self::ALLOWED_ROLES))
            ->when($roleFilter, fn ($query) => $query->whereHas('role', fn ($role) => $role->where('name', $roleFilter)))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($where) => $where
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereHas('employee', fn ($employee) => $employee->whereLike('position', "%{$search}%")));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->through(fn (User $user) => $this->present($user));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, null);

        $user = DB::transaction(function () use ($data) {
            $role = Role::where('name', $data['role'])->firstOrFail();
            $user = User::create([
                'role_id' => $role->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);

            Employee::create([
                'user_id' => $user->id,
                'position' => $data['position'],
                'phone' => $data['phone'],
            ]);

            AuditLogger::log('user.created', $user, null, [
                'role' => $data['role'],
                'name' => $data['name'],
                'email' => $data['email'],
                'position' => $data['position'],
                'phone' => $data['phone'],
                'is_active' => $data['is_active'],
                'via' => 'api',
            ]);

            return $user->load(['role:id,name,label', 'employee:user_id,position,phone']);
        });

        return response()->json($this->present($user), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->ensureSubordinate($user);
        $user->load(['role', 'employee']);
        $data = $this->validated($request, $user);

        DB::transaction(function () use ($user, $data) {
            $before = [
                'role' => $user->role?->name,
                'name' => $user->name,
                'email' => $user->email,
                'position' => $user->employee?->position,
                'phone' => $user->employee?->phone,
                'is_active' => (bool) $user->is_active,
            ];
            $role = Role::where('name', $data['role'])->firstOrFail();
            $attributes = [
                'role_id' => $role->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $data['is_active'],
            ];
            if (filled($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $user->forceFill($attributes)->save();
            Employee::updateOrCreate(
                ['user_id' => $user->id],
                ['position' => $data['position'], 'phone' => $data['phone']],
            );

            if (! $data['is_active'] || filled($data['password'])) {
                $user->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }

            AuditLogger::log('user.updated', $user, $before, [
                'role' => $data['role'],
                'name' => $data['name'],
                'email' => $data['email'],
                'position' => $data['position'],
                'phone' => $data['phone'],
                'is_active' => $data['is_active'],
                'password_reset' => filled($data['password']),
                'via' => 'api',
            ]);
        });

        $user->refresh()->load(['role:id,name,label', 'employee:user_id,position,phone']);

        return response()->json($this->present($user));
    }

    private function ensureSubordinate(User $user): void
    {
        $user->loadMissing('role');
        abort_unless($user->hasRole(...self::ALLOWED_ROLES), 404, 'Akun tidak ditemukan.');
    }

    /**
     * @return array{name: string, email: string, role: string, position: string, phone: ?string, is_active: bool, password: ?string}
     */
    private function validated(Request $request, ?User $existing): array
    {
        if (filled($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }
        if (filled($request->input('phone'))) {
            $request->merge(['phone' => Site::normalizePhone((string) $request->input('phone'))]);
        }

        $passwordRule = $existing
            ? ['nullable', 'confirmed', Password::min(10)->letters()->numbers()]
            : ['required', 'confirmed', Password::min(10)->letters()->numbers()];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existing?->id)],
            'role' => ['required', Rule::in(self::ALLOWED_ROLES)],
            'position' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^628[0-9]{7,12}$/'],
            'is_active' => ['required', 'boolean'],
            'password' => $passwordRule,
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08, 62, atau +62.',
        ]);

        return [
            'name' => trim($data['name']),
            'email' => $data['email'],
            'role' => $data['role'],
            'position' => trim($data['position']),
            'phone' => $data['phone'] ?: null,
            'is_active' => (bool) $data['is_active'],
            'password' => $data['password'] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    private function present(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->name,
            'role_label' => $user->role?->label,
            'position' => $user->employee?->position,
            'phone' => $user->employee?->phone,
            'is_active' => (bool) $user->is_active,
        ];
    }
}
