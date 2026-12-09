<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Tabel dari Tahap 2. Express adalah layanan tambahan (is_addon = 1). */
class Service extends Model
{
    use SoftDeletes;

    public const AUDIT_FIELDS = ['name', 'slug', 'price_min', 'price_max', 'is_addon', 'is_active', 'sort_order', 'description'];

    protected $fillable = self::AUDIT_FIELDS;

    protected function casts(): array
    {
        return ['price_min' => 'integer', 'price_max' => 'integer', 'is_addon' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
