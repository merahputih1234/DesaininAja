<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu penulisan ke buku kas. Semua angka dihitung dari database.
 * Pemasukan pesanan (DP/pelunasan) dicatat lewat PaymentService -> recordOrderPayment(),
 * bukan lewat jalur manual ini, supaya satu pesanan tidak tercatat ganda.
 */
class LedgerService
{
    public const MANUAL_CATEGORIES = ['expense', 'capital_in', 'owner_withdrawal'];

    public function record(array $in, User $by): FinancialTransaction
    {
        $code = (string) ($in['category'] ?? '');

        if (! in_array($code, self::MANUAL_CATEGORIES, true)) {
            throw ValidationException::withMessages([
                'category' => 'Kategori ini tidak bisa dicatat manual. Pemasukan pesanan dicatat lewat pembayaran pesanan.',
            ]);
        }

        $this->authorizeCategory($code, $by);

        $amount = (int) ($in['amount'] ?? 0);
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari 0.']);
        }
        if ($code === 'expense' && empty($in['expense_category_id'])) {
            throw ValidationException::withMessages(['expense_category_id' => 'Kategori pengeluaran wajib diisi.']);
        }
        if (empty($in['transaction_date'])) {
            throw ValidationException::withMessages(['transaction_date' => 'Tanggal transaksi wajib diisi.']);
        }

        $category = TransactionCategory::where('code', $code)->firstOrFail();
        $key = ! empty($in['idempotency_key'])
            ? substr(hash('sha256', $by->id.'|'.$in['idempotency_key']), 0, 64)
            : null;

        if ($key && ($existing = FinancialTransaction::where('idempotency_key', $key)->first())) {
            return $existing; // permintaan ulang (retry/klik ganda) -> tidak membuat baris baru
        }

        $pending = $by->hasRole('karyawan'); // pengajuan karyawan menunggu persetujuan admin

        try {
            return DB::transaction(function () use ($in, $by, $category, $amount, $key, $pending) {
                $t = FinancialTransaction::forceCreate([
                    'txn_no' => $this->nextTxnNo(),
                    'transaction_date' => $in['transaction_date'],
                    'date_verified' => true,
                    'category_id' => $category->id,
                    'direction' => $category->default_direction,
                    'amount' => $amount,
                    'method' => $in['method'] ?? null,
                    'counterparty' => $in['counterparty'] ?? null,
                    'description' => $in['description'] ?? null,
                    'expense_category_id' => $in['expense_category_id'] ?? null,
                    'proof_path' => $in['proof_path'] ?? null,
                    'status' => $pending ? 'pending' : 'approved',
                    'source' => $in['source'] ?? 'manual',
                    'idempotency_key' => $key,
                    'created_by' => $by->id,
                    'approved_by' => $pending ? null : $by->id,
                    'approved_at' => $pending ? null : now(),
                ]);

                AuditLogger::log('transaction.create', $t, null,
                    $t->only(['txn_no', 'direction', 'amount', 'status']), $by->id);

                return $t;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($key && ($existing = FinancialTransaction::where('idempotency_key', $key)->first())) {
                return $existing;
            }
            throw $e;
        }
    }

    /**
     * Penerimaan DP/pelunasan: tepat satu baris kas per pembayaran (payment_id unik).
     * Wajib dipanggil di dalam DB::transaction (nomor transaksi memakai kunci baris).
     */
    public function recordOrderPayment(Payment $payment, Order $order, User $by): FinancialTransaction
    {
        if (! $by->hasRole('admin', 'sekretaris', 'bendahara')) {
            throw new AuthorizationException('Peran Anda tidak boleh mencatat pembayaran pesanan.');
        }

        $code = $payment->type === 'dp' ? 'income_dp' : 'income_payment';
        $category = TransactionCategory::where('code', $code)->first();
        if (! $category) {
            throw new \RuntimeException("Kategori transaksi '{$code}' belum ada di tabel transaction_categories.");
        }

        $label = $payment->type === 'dp' ? 'DP' : 'Pelunasan';

        $t = FinancialTransaction::forceCreate([
            'txn_no' => $this->nextTxnNo(),
            'transaction_date' => $payment->received_at->toDateString(),
            'date_verified' => true,
            'category_id' => $category->id,
            'direction' => $category->default_direction,
            'amount' => $payment->amount,
            'method' => $payment->method,
            'counterparty' => $order->customer?->name,
            'description' => "{$label} pesanan {$order->order_no}",
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'proof_path' => $payment->proof_path,
            'status' => 'approved',
            'source' => 'order',
            'created_by' => $by->id,
            'approved_by' => $by->id,
            'approved_at' => now(),
        ]);

        AuditLogger::log('transaction.create', $t, null,
            $t->only(['txn_no', 'direction', 'amount', 'status']) + ['payment_id' => $payment->id], $by->id);

        return $t;
    }

    public function approve(FinancialTransaction $t, User $by): FinancialTransaction
    {
        return $this->decide($t, $by, 'approved');
    }

    public function reject(FinancialTransaction $t, User $by): FinancialTransaction
    {
        return $this->decide($t, $by, 'rejected');
    }

    /** Membatalkan efek transaksi dengan baris lawan; baris asli TIDAK diubah. */
    public function reverse(FinancialTransaction $t, User $by, string $reason, ?string $date = null): FinancialTransaction
    {
        return DB::transaction(function () use ($t, $by, $reason, $date) {
            $orig = FinancialTransaction::whereKey($t->id)->lockForUpdate()->firstOrFail();

            if ($orig->status !== 'approved') {
                throw ValidationException::withMessages(['transaction' => 'Hanya transaksi berstatus approved yang bisa dibalik.']);
            }
            if ($orig->reverses_id) {
                throw ValidationException::withMessages(['transaction' => 'Transaksi pembalik tidak bisa dibalik lagi.']);
            }
            if (FinancialTransaction::where('reverses_id', $orig->id)->exists()) {
                throw ValidationException::withMessages(['transaction' => 'Transaksi ini sudah pernah dibalik.']);
            }

            $rev = FinancialTransaction::create([
                'txn_no' => $this->nextTxnNo(),
                'transaction_date' => $date ?? now()->toDateString(),
                'date_verified' => true,
                'category_id' => $orig->category_id,
                'direction' => $orig->direction === 'in' ? 'out' : 'in',
                'amount' => $orig->amount,
                'counterparty' => $orig->counterparty,
                'description' => "Pembalikan {$orig->txn_no}: {$reason}",
                'expense_category_id' => $orig->expense_category_id,
                'order_id' => $orig->order_id,
                'reverses_id' => $orig->id,
                'status' => 'approved',
                'source' => 'manual',
                'created_by' => $by->id,
                'approved_by' => $by->id,
                'approved_at' => now(),
            ]);

            AuditLogger::log('transaction.reverse', $rev, null,
                ['reverses' => $orig->txn_no, 'reason' => $reason], $by->id);

            return $rev;
        });
    }

    /**
     * Ringkasan keuangan, dihitung dari database.
     * Dengan rentang tanggal, baris tanpa tanggal (data historis belum diverifikasi) tidak ikut.
     */
    public function summary(?string $from = null, ?string $to = null): array
    {
        $revenue = $this->net('is_revenue', 'in', $from, $to);
        $expense = $this->net('is_expense', 'out', $from, $to);

        return [
            'revenue' => $revenue,
            'expense' => $expense,
            'profit' => $revenue - $expense,
            'cash' => $this->net('', 'in', $from, $to),
            'undated_rows_excluded' => ($from || $to)
                ? FinancialTransaction::where('status', 'approved')->whereNull('transaction_date')->count()
                : 0,
        ];
    }

    private function net(string $flag, string $plus, ?string $from, ?string $to): int
    {
        $q = DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->where('f.status', 'approved');

        if ($flag !== '') {
            $q->where("c.$flag", true);
        }
        if ($from) {
            $q->whereDate('f.transaction_date', '>=', $from);
        }
        if ($to) {
            $q->whereDate('f.transaction_date', '<=', $to);
        }

        return (int) $q->selectRaw(
            'COALESCE(SUM(CASE WHEN f.direction = ? THEN f.amount ELSE -f.amount END), 0) AS s',
            [$plus]
        )->value('s');
    }

    private function decide(FinancialTransaction $t, User $by, string $status): FinancialTransaction
    {
        return DB::transaction(function () use ($t, $by, $status) {
            $row = FinancialTransaction::whereKey($t->id)->lockForUpdate()->firstOrFail();

            if ($row->status !== 'pending') {
                throw ValidationException::withMessages(['transaction' => 'Hanya transaksi berstatus pending yang bisa diproses.']);
            }

            $row->forceFill(['status' => $status, 'approved_by' => $by->id, 'approved_at' => now()])->save();
            AuditLogger::log("transaction.$status", $row, ['status' => 'pending'], ['status' => $status], $by->id);

            return $row;
        });
    }

    private function authorizeCategory(string $code, User $by): void
    {
        $ok = match (true) {
            $by->hasRole('admin', 'sekretaris') => true,
            $by->hasRole('bendahara') => $code === 'expense',
            $by->hasRole('karyawan') => $code === 'expense',
            default => false,
        };

        if (! $ok) {
            throw new AuthorizationException('Peran Anda tidak boleh mencatat jenis transaksi ini.');
        }
    }

    /** Nomor urut per tahun, aman dari balapan (baris pengunci di business_settings). */
    private function nextTxnNo(): string
    {
        $year = now()->format('Y');
        $key = "txn_seq_$year";

        $row = DB::table('business_settings')->where('key', $key)->lockForUpdate()->first();
        if ($row) {
            $n = ((int) $row->value) + 1;
            DB::table('business_settings')->where('key', $key)->update(['value' => (string) $n, 'updated_at' => now()]);
        } else {
            $n = 1;
            DB::table('business_settings')->insert([
                'key' => $key, 'value' => '1', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return sprintf('TRX-%s-%06d', $year, $n);
    }
}
