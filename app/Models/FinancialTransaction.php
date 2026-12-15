<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buku besar kas. Baris yang sudah disetujui bersifat PERMANEN:
 * tidak boleh diubah atau dihapus. Koreksi = transaksi pembalik (LedgerService::reverse).
 * Pertahanan berlapis: guard model ini + trigger MySQL (migration 000006).
 */
class FinancialTransaction extends Model
{
    protected $fillable = [
        'txn_no', 'transaction_date', 'date_verified', 'category_id', 'direction', 'amount',
        'method', 'counterparty', 'description', 'expense_category_id', 'order_id', 'payment_id',
        'reverses_id', 'status', 'proof_path', 'source', 'is_historical', 'idempotency_key',
        'created_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date:Y-m-d',
            'date_verified' => 'boolean',
            'is_historical' => 'boolean',
            'amount' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $m) {
            if ($m->getOriginal('status') !== 'pending' && ! $m->getOriginal('is_historical')) {
                throw new \LogicException('Transaksi kas bersifat permanen dan tidak boleh diubah. Gunakan transaksi pembalik.');
            }
        });

        static::deleting(function (self $m) {
            if (! $m->is_historical) {
                throw new \LogicException('Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.');
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class, 'category_id');
    }
}
