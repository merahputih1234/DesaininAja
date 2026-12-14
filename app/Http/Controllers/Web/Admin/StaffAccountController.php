<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffAccountController extends Controller
{
    private const ALLOWED_ROLES = ['karyawan', 'bendahara'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = $request->query('role');
        if (! is_string($roleFilter) || ! in_array($roleFilter, self::ALLOWED_ROLES, true)) {
            $roleFilter = null;
        }

        $base = User::query()
            ->with(['role', 'employee'])
            ->whereHas('role', fn ($q) => $q->whereIn('name', self::ALLOWED_ROLES));

        $accounts = (clone $base)
            ->when($roleFilter, fn ($q) => $q->whereHas('role', fn ($r) => $r->where('name', $roleFilter)))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%")
                        ->orWhereHas('employee', fn ($e) => $e->whereLike('position', "%{$search}%"));
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $allSubordinates = (clone $base)->get(['id', 'role_id', 'is_active']);
        $roleMap = Role::whereIn('name', self::ALLOWED_ROLES)->pluck('id', 'name');

        $counts = [
            'total'     => $allSubordinates->count(),
            'karyawan'  => $allSubordinates->where('role_id', $roleMap->get('karyawan'))->count(),
            'bendahara' => $allSubordinates->where('role_id', $roleMap->get('bendahara'))->count(),
            'active'    => $allSubordinates->where('is_active', true)->count(),
        ];

        $orderCounts = DB::table('orders')
            ->whereNull('deleted_at')
            ->whereNotNull('designer_id')
            ->selectRaw('designer_id, COUNT(*) as total')
            ->groupBy('designer_id')
            ->pluck('total', 'designer_id');

        $admins = User::query()
            ->with(['role', 'employee'])
            ->whereHas('role', fn ($q) => $q->where('name', 'admin'))
            ->orderBy('name')
            ->get();

        return view('admin.accounts.index', [
            'accounts'    => $accounts,
            'admins'      => $admins,
            'search'      => $search,
            'roleFilter'  => $roleFilter,
            'counts'      => $counts,
            'orderCounts' => $orderCounts,
        ]);
    }

    public function create(): View
    {
        return view('admin.accounts.form', [
            'account' => null,
            'roles'   => $this->subordinateRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $user = DB::transaction(function () use ($data) {
            $role = Role::where('name', $data['role'])->firstOrFail();

            $user = User::create([
                'role_id'   => $role->id,
                'name'      => $data['name'],
                'email'     => $data['email'],
                'password'  => $data['password'],
                'is_active' => $data['is_active'],
            ]);

            Employee::create([
                'user_id'  => $user->id,
                'position' => $data['position'],
                'phone'    => $data['phone'],
            ]);

            AuditLogger::log('user.created', $user, null, [
                'role'      => $data['role'],
                'name'      => $data['name'],
                'email'     => $data['email'],
                'position'  => $data['position'],
                'phone'     => $data['phone'],
                'is_active' => $data['is_active'],
            ]);

            return $user->load('role');
        });

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', "Akun {$user->name} ({$user->role->label}) berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        $this->ensureSubordinate($user);
        $user->load(['role', 'employee']);

        return view('admin.accounts.form', [
            'account' => $user,
            'roles'   => $this->subordinateRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureSubordinate($user);
        $user->load(['role', 'employee']);

        $data = $this->validated($request, $user);

        DB::transaction(function () use ($user, $data) {
            $before = [
                'role'      => $user->role?->name,
                'name'      => $user->name,
                'email'     => $user->email,
                'position'  => $user->employee?->position,
                'phone'     => $user->employee?->phone,
                'is_active' => (bool) $user->is_active,
            ];

            $role = Role::where('name', $data['role'])->firstOrFail();

            $attrs = [
                'role_id'   => $role->id,
                'name'      => $data['name'],
                'email'     => $data['email'],
                'is_active' => $data['is_active'],
            ];
            if (filled($data['password'])) {
                $attrs['password'] = $data['password'];
            }

            $user->forceFill($attrs)->save();

            Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'position' => $data['position'],
                    'phone'    => $data['phone'],
                ]
            );

            if (! $data['is_active'] || filled($data['password'])) {
                $user->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }

            AuditLogger::log('user.updated', $user, $before, [
                'role'           => $data['role'],
                'name'           => $data['name'],
                'email'          => $data['email'],
                'position'       => $data['position'],
                'phone'          => $data['phone'],
                'is_active'      => $data['is_active'],
                'password_reset' => filled($data['password']),
            ]);
        });

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', "Akun {$user->fresh()->name} berhasil diperbarui.");
    }

    private function ensureSubordinate(User $user): void
    {
        $user->loadMissing('role');
        abort_unless($user->hasRole(...self::ALLOWED_ROLES), 403, 'Akun admin tidak dapat diubah dari halaman ini.');
    }

    /** @return Collection<int, Role> */
    private function subordinateRoles(): Collection
    {
        return Role::query()
            ->whereIn('name', self::ALLOWED_ROLES)
            ->get()
            ->sortBy(fn (Role $r) => array_search($r->name, self::ALLOWED_ROLES, true))
            ->values();
    }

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

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existing?->id)],
            'role'     => ['required', Rule::in(self::ALLOWED_ROLES)],
            'position' => ['required', 'string', 'max:100'],
            'phone'    => ['nullable', 'regex:/^628[0-9]{7,12}$/'],
            'is_active' => ['required', 'boolean'],
            'password' => $passwordRule,
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex'  => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.',
        ]);

        return [
            'name'      => trim($validated['name']),
            'email'     => $validated['email'],
            'role'      => $validated['role'],
            'position'  => trim($validated['position']),
            'phone'     => $validated['phone'] ?: null,
            'is_active' => (bool) $validated['is_active'],
            'password'  => $validated['password'] ?? null,
        ];
    }
}
