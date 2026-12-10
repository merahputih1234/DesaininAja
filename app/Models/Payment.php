<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pembayaran pesanan (DP atau pelunasan). Satu pembayaran = satu baris di financial_transactions (payment_id). */
class Payment extends Model
{
    protected $fillable = ['order_id', 'type', 'amount', 'received_at', 'method', 'proof_path', 'status', 'verified_by'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'received_at' => 'date'];
    }
}
