<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use App\Models\TransactionCategory;
use App\Services\AuditLogger;
use App\Services\FinanceExcelExportService;
use App\Services\LedgerService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    private const KINDS = ['expense' => 'Pengeluaran', 'capital_in' => 'Tambahan modal', 'owner_withdrawal' => 'Penarikan pemilik'];

    public function __construct(private LedgerService $ledger, private PaymentService $payments) {}

    private function financeOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris', 'bendahara'), 403);
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin'), 403);
    }

    /** Buku kas dan ringkasan (semua / bulanan / tahunan): admin dan bendahara. */
    public function index(Request $request, FinanceExcelExportService $exporter): View
    {
        $this->financeOnly($request);
        $status = $request->query('status');
        $period = $request->query('period', 'all');
        $month = $request->filled('month') ? (int) $request->query('month') : null;
        $year = $request->filled('year') ? (int) $request->query('year') : null;

        $meta = $exporter->resolvePeriod(is_string($period) ? $period : 'all', $month, $year);

        $rows = DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->leftJoin('expense_categories as e', 'e.id', '=', 'f.expense_category_id')
            ->leftJoin('orders as o', 'o.id', '=', 'f.order_id')
            ->leftJoin('users as u', 'u.id', '=', 'f.created_by')
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('f.status', $status))
            ->when($meta['from'], fn ($q, $v) => $q->whereDate('f.transaction_date', '>=', $v))
            ->when($meta['to'], fn ($q, $v) => $q->whereDate('f.transaction_date', '<=', $v))
            ->orderByRaw('f.transaction_date IS NULL')->orderByDesc('f.transaction_date')->orderByDesc('f.id')
            ->select('f.*', 'c.name as category_name', 'e.name as expense_name', 'o.order_no', 'u.name as creator_name')
            ->paginate(25)->withQueryString();

        $years = DB::table('financial_transactions')
            ->whereNotNull('transaction_date')
            ->pluck('transaction_date')
            ->map(fn ($d) => (int) substr((string) $d, 0, 4))
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return view('finance.index', [
            'summary' => $this->ledger->summary($meta['from'], $meta['to']),
            'rows' => $rows,
            'reversed' => DB::table('financial_transactions')->whereNotNull('reverses_id')->pluck('reverses_id')->flip(),
            'pending' => FinancialTransaction::where('status', 'pending')->count(),
            'status' => $status,
            'period' => $meta['period'],
            'month' => $meta['month'],
            'year' => $meta['year'],
            'periodLabel' => $meta['label'],
            'availableYears' => $years,
            'isAdmin' => $request->user()->hasRole('admin', 'sekretaris'),
            'canManageHistory' => $request->user()->hasRole('admin'),
        ]);
    }

    /** Export laporan keuangan (semua / bulanan / tahunan) ke Excel (.xlsx). */
    public function export(Request $request, FinanceExcelExportService $exporter): Response
    {
        $this->financeOnly($request);
        $data = $request->validate([
            'period' => ['nullable', Rule::in(['all', 'monthly', 'yearly'])],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $file = $exporter->generate(
            $data['period'] ?? 'all',
            isset($data['month']) ? (int) $data['month'] : null,
            isset($data['year']) ? (int) $data['year'] : null,
        );

        return response($file['content'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /** Pengajuan milik karyawan sendiri. */
    public function mine(Request $request): View
    {
        $rows = DB::table('financial_transactions as f')
            ->leftJoin('expense_categories as e', 'e.id', '=', 'f.expense_category_id')
            ->where('f.created_by', $request->user()->id)
            ->orderByDesc('f.id')->select('f.*', 'e.name as expense_name')->paginate(20);

        return view('finance.mine', ['rows' => $rows]);
    }

    public function create(Request $request): View
    {
        return view('finance.form', [
            'kinds' => $request->user()->hasRole('admin', 'sekretaris') ? self::KINDS : ['expense' => self::KINDS['expense']],
            'categories' => DB::table('expense_categories')->orderBy('name')->get(),
            'methods' => PaymentService::METHODS,
            'isKaryawan' => $request->user()->hasRole('karyawan'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(self::KINDS))],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'expense_category_id' => ['required_if:category,expense', 'nullable', 'integer', 'exists:expense_categories,id'],
            'method' => ['nullable', Rule::in(array_keys(PaymentService::METHODS))],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
            'proof' => [Rule::requiredIf($user->hasRole('karyawan') && $request->input('category') === 'expense'), 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            '_once' => ['required', 'string', 'max:64'],
        ], [
            'transaction_date.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'expense_category_id.required_if' => 'Pilih kategori pengeluaran.',
            'proof.required' => 'Bukti pengeluaran wajib diunggah untuk pengajuan.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
        ]);

        $stored = $request->file('proof')?->store('proofs/expenses', 'local'); // disk privat
        try {
            // LedgerService yang memutuskan boleh/tidaknya per peran, dan idempotency_key mencegah catatan ganda.
            $txn = $this->ledger->record([
                'category' => $data['category'], 'transaction_date' => $data['transaction_date'], 'amount' => $data['amount'],
                'expense_category_id' => $data['category'] === 'expense' ? $data['expense_category_id'] : null,
                'method' => $data['method'] ?? null, 'counterparty' => $data['counterparty'] ?? null, 'description' => $data['description'],
                'proof_path' => $stored, 'idempotency_key' => $data['_once'],
            ], $user);
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $e;
        }
        if ($stored && $txn->proof_path !== $stored) {
            Storage::disk('local')->delete($stored); // kirim ulang: baris lama yang dipakai
        }

        if ($user->hasRole('karyawan')) {
            return redirect()->route('finance.mine')->with('status', "Pengajuan {$txn->txn_no} terkirim, menunggu persetujuan admin.");
        }

        return redirect()->route('finance.index')->with('status', "Transaksi {$txn->txn_no} dicatat.");
    }

    public function edit(Request $request, int $transaction): View
    {
        $this->adminOnly($request);
        $t = FinancialTransaction::findOrFail($transaction);
        abort_unless($t->is_historical, 404);

        return view('finance.edit', [
            'transaction' => $t,
            'categories' => DB::table('transaction_categories')->orderBy('name')->get(),
            'expenseCategories' => DB::table('expense_categories')->orderBy('name')->get(),
            'methods' => PaymentService::METHODS,
        ]);
    }

    public function update(Request $request, int $transaction): RedirectResponse
    {
        $this->adminOnly($request);
        $t = FinancialTransaction::findOrFail($transaction);
        abort_unless($t->is_historical, 404);

        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:transaction_categories,id'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'method' => ['nullable', Rule::in(array_keys(PaymentService::METHODS))],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'transaction_date.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
        ]);

        $category = TransactionCategory::findOrFail($data['category_id']);
        if ($category->code === 'expense' && empty($data['expense_category_id'])) {
            throw ValidationException::withMessages(['expense_category_id' => 'Pilih kategori pengeluaran.']);
        }

        $before = $t->only([
            'transaction_date', 'category_id', 'direction', 'amount', 'method',
            'counterparty', 'description', 'expense_category_id', 'date_verified', 'proof_path',
        ]);

        $stored = $request->file('proof')?->store(
            $t->payment_id ? 'proofs/payments' : ($category->code === 'expense' ? 'proofs/expenses' : 'proofs/transactions'),
            'local'
        );

        try {
            DB::transaction(function () use ($t, $data, $category, $before, $request, $stored) {
                $proofPath = $stored ?: $t->proof_path;

                $t->forceFill([
                    'transaction_date' => $data['transaction_date'] ?: null,
                    'date_verified' => ! empty($data['transaction_date']),
                    'category_id' => $category->id,
                    'direction' => $category->default_direction,
                    'amount' => $data['amount'],
                    'method' => $data['method'] ?? null,
                    'counterparty' => $data['counterparty'] ?? null,
                    'description' => $data['description'],
                    'expense_category_id' => $category->code === 'expense' ? $data['expense_category_id'] : null,
                    'proof_path' => $proofPath,
                ])->save();

                if ($stored && $t->payment_id) {
                    Payment::findOrFail($t->payment_id)->update(['proof_path' => $stored]);
                }

                AuditLogger::log('transaction.updated', $t, $before, $t->only([
                    'transaction_date', 'category_id', 'direction', 'amount', 'method',
                    'counterparty', 'description', 'expense_category_id', 'date_verified', 'proof_path',
                ]), $request->user()->id);
            });
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $e;
        }

        if ($stored && $before['proof_path'] && $before['proof_path'] !== $stored) {
            Storage::disk('local')->delete($before['proof_path']);
        }

        return redirect()->route('finance.index')->with('status', "Riwayat transaksi {$t->txn_no} diperbarui.");
    }

    public function destroy(Request $request, int $transaction): RedirectResponse
    {
        $this->adminOnly($request);
        $t = FinancialTransaction::findOrFail($transaction);
        abort_unless($t->is_historical, 404);

        $txnNo = $t->txn_no;
        $before = $t->only([
            'txn_no', 'transaction_date', 'category_id', 'direction', 'amount',
            'method', 'counterparty', 'description', 'expense_category_id', 'proof_path',
        ]);
        $proofPath = $t->proof_path;

        DB::transaction(function () use ($t, $before, $request) {
            $t->delete();
            AuditLogger::log('transaction.deleted', $t, $before, null, $request->user()->id);
        });

        if ($proofPath) {
            Storage::disk('local')->delete($proofPath);
        }

        return redirect()->route('finance.index')->with('status', "Riwayat transaksi {$txnNo} dihapus.");
    }

    public function approve(Request $request, int $transaction): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris'), 403);
        $t = $this->ledger->approve(FinancialTransaction::findOrFail($transaction), $request->user());

        return back()->with('status', "{$t->txn_no} disetujui dan masuk ke kas.");
    }

    public function reject(Request $request, int $transaction): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris'), 403);
        $t = $this->ledger->reject(FinancialTransaction::findOrFail($transaction), $request->user());

        return back()->with('status', "{$t->txn_no} ditolak.");
    }

    public function reverse(Request $request, int $transaction): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris'), 403);
        $t = FinancialTransaction::findOrFail($transaction);
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Alasan pembalikan wajib diisi.']);

        if ($t->payment_id) {
            // Pembayaran pesanan: balik lewat PaymentService agar status pembayaran ikut berubah.
            $this->payments->reverse(Payment::findOrFail($t->payment_id), $request->user(), $data['reason']);
        } else {
            $this->ledger->reverse($t, $request->user(), $data['reason']);
        }

        return back()->with('status', "{$t->txn_no} dibalik. Baris asli tetap tersimpan sebagai riwayat.");
    }

    public function proof(Request $request, int $transaction): StreamedResponse
    {
        $t = FinancialTransaction::findOrFail($transaction);
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'sekretaris', 'bendahara') || (int) $t->created_by === (int) $user->id, 403);
        abort_unless($t->proof_path && Storage::disk('local')->exists($t->proof_path), 404);

        return Storage::disk('local')->response($t->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
