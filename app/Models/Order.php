<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_no', 'customer_id', 'designer_id', 'status', 'ordered_at', 'deadline_at', 'brief',
        'total_price', 'is_express', 'revision_count', 'source', 'is_historical',
        'cancelled_at', 'cancel_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'ordered_at' => 'date',
            'deadline_at' => 'datetime',
            'is_express' => 'boolean',
            'is_historical' => 'boolean',
            'total_price' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'designer_id');
    }

    /** Admin & bendahara melihat semua; karyawan hanya pesanan yang ditugaskan kepadanya. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->hasRole('admin', 'bendahara')) {
            return $q;
        }
        $employeeId = $user->employee?->id;

        return $employeeId ? $q->where('designer_id', $employeeId) : $q->whereRaw('1 = 0');
    }
}
