<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Order $order): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($user->hasRole('admin', 'bendahara')) {
            return true;
        }

        $employeeId = $user->employee?->id;

        return $employeeId !== null && $employeeId === $order->designer_id;
    }
}
