<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** DP dan pelunasan pesanan. Setiap pembayaran menghasilkan tepat satu baris kas lewat LedgerService. */
class PaymentService
{
    public const TYPES = ['dp' => 'DP', 'pelunasan' => 'Pelunasan'];

    public const METHODS = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'lainnya' => 'Lainnya'];

    public function __construct(private LedgerService $ledger) {}

    /** Uang yang sudah diterima untuk pesanan ini, dihitung dari buku kas (setelah dikurangi pembalikan/pengembalian). */
    public function paidAmount(int $orderId): int
    {
        return (int) DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->where('f.order_id', $orderId)->where('f.status', 'approved')
            ->where(fn ($q) => $q->where('c.is_revenue', true)->orWhere('c.code', 'refund'))
            ->selectRaw("COALESCE(SUM(CASE WHEN f.direction = 'in' THEN f.amount ELSE -f.amount END), 0) AS s")
            ->value('s');
    }

    public function remaining(Order $order): int
    {
        return max(0, (int) $order->total_price - $this->paidAmount($order->id));
    }

    public function record(Order $order, array $data, User $by, ?UploadedFile $proof = null, ?string $copyProofFrom = null): Payment
    {
        if (! $by->hasRole('admin', 'sekretaris', 'bendahara')) {
            throw new AuthorizationException('Peran Anda tidak boleh mencatat pembayaran.');
        }
        if ($proof && ! $by->hasRole('admin')) {
            throw new AuthorizationException('Hanya owner yang boleh menambahkan bukti pembayaran.');
        }

        // Bukti disimpan di disk privat (di luar folder publik).
        $stored = $proof?->store('proofs/payments', 'local');
        if ($proof && ! $stored) {
            throw new \RuntimeException('Bukti pembayaran gagal disimpan.');
        }
        if (! $stored && $copyProofFrom && Storage::disk('local')->exists($copyProofFrom)) {
            $ext = pathinfo($copyProofFrom, PATHINFO_EXTENSION) ?: 'jpg';
            $target = 'proofs/payments/'.uniqid('qris_', true).'.'.$ext;
            if (Storage::disk('local')->copy($copyProofFrom, $target)) {
                $stored = $target;
            }
        }

        try {
            return DB::transaction(function () use ($order, $data, $by, $stored) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $type = $data['type'];
                $amount = (int) $data['amount'];

                if ($order->status === 'dibatalkan') {
                    throw ValidationException::withMessages(['amount' => 'Pesanan yang dibatalkan tidak bisa menerima pembayaran.']);
                }
                $remaining = $this->remaining($order);
                if ($remaining <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Pesanan ini sudah lunas.']);
                }
                if (DB::table('payments')->where('order_id', $order->id)->where('type', $type)->where('status', '!=', 'reversed')->exists()) {
                    throw ValidationException::withMessages(['type' => self::TYPES[$type].' untuk pesanan ini sudah tercatat. Jika salah catat, admin bisa membalikkannya dulu.']);
                }
                if ($type === 'dp' && $amount > $remaining) {
                    throw ValidationException::withMessages(['amount' => 'DP melebihi sisa tagihan Rp'.number_format($remaining, 0, ',', '.').'.']);
                }
                if ($type === 'pelunasan' && $amount !== $remaining) {
                    throw ValidationException::withMessages(['amount' => 'Nominal pelunasan harus sama dengan sisa tagihan Rp'.number_format($remaining, 0, ',', '.').'.']);
                }

                $payment = Payment::create([
                    'order_id' => $order->id, 'type' => $type, 'amount' => $amount, 'received_at' => $data['received_at'],
                    'method' => $data['method'] ?? null, 'proof_path' => $stored, 'status' => 'verified', 'verified_by' => $by->id,
                ]);
                $this->ledger->recordOrderPayment($payment, $order, $by);
                AdminNotificationService::paymentRecorded($payment, $order, $by);

                if ($type === 'dp' && in_array($order->status, ['menunggu_dp', 'menunggu_konfirmasi'], true)) {
                    $before = $order->only(['status']);
                    $order->update(['status' => 'menunggu_pengerjaan']);
                    AuditLogger::log('order.status_changed', $order, $before, ['status' => 'menunggu_pengerjaan', 'reason' => 'DP diterima'], $by->id);
                    AdminNotificationService::processUpdated($order, $before['status'], 'menunggu_pengerjaan', $by, 'DP diterima');
                }
                AuditLogger::log('payment.recorded', $payment, null, $payment->only(['order_id', 'type', 'amount', 'received_at', 'method']), $by->id);

                return $payment;
            });
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $e;
        }
    }

    public function attachProof(Payment $payment, UploadedFile $proof, User $by): Payment
    {
        if (! $by->hasRole('admin')) {
            throw new AuthorizationException('Hanya owner yang boleh menambahkan bukti pembayaran.');
        }

        $stored = $proof->store('proofs/payments', 'local');
        if (! $stored) {
            throw new \RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($payment, $stored, $by) {
                $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                if (filled($locked->proof_path)) {
                    throw ValidationException::withMessages(['proof' => 'Bukti pembayaran sudah tersedia untuk transaksi ini.']);
                }

                $locked->update(['proof_path' => $stored]);
                AuditLogger::log('payment.proof_attached', $locked, ['proof_path' => null], ['proof_path' => $stored], $by->id);

                return $locked;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }
    }

    /** Membalik pembayaran (salah catat atau pengembalian dana): baris kas dibalik, pembayaran ditandai reversed. */
    public function reverse(Payment $payment, User $by, string $reason): Payment
    {
        if (! $by->hasRole('admin', 'sekretaris')) {
            throw new AuthorizationException('Hanya admin yang boleh membalik pembayaran.');
        }

        return DB::transaction(function () use ($payment, $by, $reason) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status === 'reversed') {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah dibalik.']);
            }
            $txn = FinancialTransaction::where('payment_id', $p->id)->first();
            if (! $txn) {
                throw ValidationException::withMessages(['payment' => 'Catatan kas untuk pembayaran ini tidak ditemukan.']);
            }

            $this->ledger->reverse($txn, $by, $reason);
            $old = $p->status;
            $p->update(['status' => 'reversed']);
            AuditLogger::log('payment.reversed', $p, ['status' => $old], ['status' => 'reversed', 'reason' => $reason], $by->id);

            return $p;
        });
    }
}
