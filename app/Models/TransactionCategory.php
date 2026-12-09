<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionCategory extends Model
{
    protected $fillable = ['code', 'name', 'default_direction', 'is_revenue', 'is_expense'];

    protected function casts(): array
    {
        return ['is_revenue' => 'boolean', 'is_expense' => 'boolean'];
    }
}
