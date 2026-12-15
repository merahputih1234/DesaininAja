<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Pencatatan pengeluaran (dan modal/penarikan oleh admin) dari aplikasi, dengan foto bukti. */
class ExpenseController extends Controller
{
    private const KINDS = ['expense', 'capital_in', 'owner_withdrawal'];

    public function __construct(private LedgerService $ledger) {}

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(self::KINDS)],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'expense_category_id' => ['required_if:category,expense', 'nullable', 'integer', 'exists:expense_categories,id'],
            'method' => ['nullable', Rule::in(['tunai', 'transfer', 'qris', 'lainnya'])],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
            'proof' => [Rule::requiredIf($user->hasRole('karyawan') && $request->input('category') === 'expense'), 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'proof.required' => 'Bukti pengeluaran wajib diunggah untuk pengajuan.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
        ]);

        $stored = $request->file('proof')?->store('proofs/expenses', 'local'); // disk privat
        try {
            // LedgerService yang memutuskan boleh/tidaknya per peran; Idempotency-Key mencegah catatan ganda.
            $txn = $this->ledger->record([
                'category' => $data['category'], 'transaction_date' => $data['transaction_date'], 'amount' => $data['amount'],
                'expense_category_id' => $data['category'] === 'expense' ? $data['expense_category_id'] : null,
                'method' => $data['method'] ?? null, 'counterparty' => $data['counterparty'] ?? null, 'description' => $data['description'],
                'proof_path' => $stored, 'idempotency_key' => $request->header('Idempotency-Key'), 'source' => 'manual',
            ], $user);
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $e;
        }
        $duplicate = ! $txn->wasRecentlyCreated; // permintaan ulang dengan Idempotency-Key yang sama
        if ($duplicate && $stored) {
            Storage::disk('local')->delete($stored);
        }

        return response()->json(['transaction' => [
            'id' => $txn->id, 'txn_no' => $txn->txn_no, 'status' => $txn->status, 'direction' => $txn->direction,
            'amount' => (int) $txn->amount, 'date' => $txn->transaction_date ? Carbon::parse($txn->transaction_date)->toDateString() : null, 'description' => $txn->description,
        ], 'duplicate' => $duplicate], $duplicate ? 200 : 201);
    }

    public function proof(Request $request, int $transaction): StreamedResponse
    {
        $t = FinancialTransaction::findOrFail($transaction);
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'bendahara') || (int) $t->created_by === (int) $user->id, 403);
        abort_unless($t->proof_path && Storage::disk('local')->exists($t->proof_path), 404);

        return Storage::disk('local')->response($t->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
