<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Services\FinanceExcelExportService;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function summary(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FinancialTransaction::class);

        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return response()->json($this->ledger->summary($data['from'] ?? null, $data['to'] ?? null));
    }

    public function export(Request $request, FinanceExcelExportService $exporter): Response
    {
        Gate::authorize('viewAny', FinancialTransaction::class);

        $data = $request->validate([
            'period' => ['nullable', Rule::in(['all', 'monthly', 'yearly'])],
            'month'  => ['nullable', 'integer', 'min:1', 'max:12'],
            'year'   => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $file = $exporter->generate(
            $data['period'] ?? 'all',
            isset($data['month']) ? (int) $data['month'] : null,
            isset($data['year']) ? (int) $data['year'] : null,
        );

        return response($file['content'], 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $file['filename'] . '"',
            'Cache-Control'       => 'no-store, no-cache',
        ]);
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', FinancialTransaction::class);

        $f = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'category' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
        ]);

        return FinancialTransaction::query()
            ->with('category:id,code')
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('code', $v)))
            ->orderByRaw('transaction_date IS NULL')->orderByDesc('transaction_date')->orderByDesc('id')
            ->paginate(30)
            ->through(fn (FinancialTransaction $t) => self::present($t));
    }

    /** Pengajuan milik sendiri (aman untuk semua peran; tidak membuka saldo). */
    public function mine(Request $request)
    {
        return FinancialTransaction::query()
            ->with('category:id,code')
            ->where('created_by', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(30)
            ->through(fn (FinancialTransaction $t) => self::present($t));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', FinancialTransaction::class);

        $data = $request->validate([
            'category' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['nullable', 'in:tunai,transfer,qris,ewallet'],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
        ]);

        $key = $request->header('Idempotency-Key');
        abort_if($key !== null && strlen($key) > 100, 422, 'Idempotency-Key terlalu panjang.');
        $data['idempotency_key'] = $key;

        $t = $this->ledger->record($data, $request->user());

        return response()->json(self::present($t), $t->wasRecentlyCreated ? 201 : 200);
    }

    public function approve(Request $request, FinancialTransaction $transaction): JsonResponse
    {
        Gate::authorize('approve', $transaction);

        return response()->json(self::present($this->ledger->approve($transaction, $request->user())));
    }

    public function reject(Request $request, FinancialTransaction $transaction): JsonResponse
    {
        Gate::authorize('approve', $transaction);

        return response()->json(self::present($this->ledger->reject($transaction, $request->user())));
    }

    public function reverse(Request $request, FinancialTransaction $transaction): JsonResponse
    {
        Gate::authorize('reverse', $transaction);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $rev = $this->ledger->reverse($transaction, $request->user(), $data['reason'], $data['date'] ?? null);

        return response()->json(self::present($rev), 201);
    }

    public static function present(FinancialTransaction $t): array
    {
        return [
            'id' => $t->id,
            'txn_no' => $t->txn_no,
            'transaction_date' => $t->transaction_date?->toDateString(),
            'date_verified' => $t->date_verified,
            'category' => $t->category?->code,
            'direction' => $t->direction,
            'amount' => $t->amount,
            'counterparty' => $t->counterparty,
            'description' => $t->description,
            'status' => $t->status,
            'source' => $t->source,
            'is_historical' => $t->is_historical,
            'reverses_id' => $t->reverses_id,
        ];
    }
}
