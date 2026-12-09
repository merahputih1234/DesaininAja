<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

trait SeedsDesaininaja
{
    protected function seedAll(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    /** $name: fakhriza | ifan | fadila | della | ronggo */
    protected function person(string $name): User
    {
        return User::where('email', "$name@desaininaja.test")->firstOrFail();
    }

    protected function setPassword(User $user, string $plain): void
    {
        $user->forceFill(['password' => Hash::make($plain)])->save();
    }

    protected function expenseCategoryId(string $name): int
    {
        return (int) \DB::table('expense_categories')->where('name', $name)->value('id');
    }
}
