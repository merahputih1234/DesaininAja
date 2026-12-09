<?php

namespace App\Policies;

use App\Models\FinancialTransaction;
use App\Models\User;

class FinancialTransactionPolicy
{
    /** Melihat daftar/ringkasan kas: hanya admin & bendahara. */
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole('admin', 'bendahara');
    }

    public function view(User $user, FinancialTransaction $t): bool
    {
        return $this->viewAny($user) || $t->created_by === $user->id;
    }

    /** Semua peran boleh mengajukan; batasan kategori per peran ada di LedgerService. */
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function approve(User $user, FinancialTransaction $t): bool
    {
        return $user->is_active && $user->hasRole('admin');
    }

    public function reverse(User $user, FinancialTransaction $t): bool
    {
        return $user->is_active && $user->hasRole('admin');
    }
}
