<?php

namespace App\Models;

use App\Support\QrisSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_no', 'customer_id', 'designer_id', 'status', 'ordered_at', 'deadline_at', 'brief',
        'total_price', 'dp_amount', 'public_token', 'is_express', 'revision_count', 'source', 'is_historical',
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
            'dp_amount' => 'integer',
        ];
    }

    public function effectiveDpAmount(): int
    {
        $total = (int) $this->total_price;
        if ($total <= 0) {
            return 0;
        }
        $dp = $this->dp_amount !== null && $this->dp_amount > 0
            ? (int) $this->dp_amount
            : QrisSettings::defaultDpAmount($total);

        return min($total, max(1, $dp));
    }

    public function paymentConfirmations(): HasMany
    {
        return $this->hasMany(PaymentConfirmation::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'designer_id');
    }

    /** Admin, sekretaris, dan bendahara melihat semua; tim hanya pesanan yang ditugaskan kepadanya. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->hasRole('admin', 'sekretaris', 'bendahara')) {
            return $q;
        }
        $employeeId = $user->employee?->id;

        return $employeeId ? $q->where('designer_id', $employeeId) : $q->whereRaw('1 = 0');
    }
}
