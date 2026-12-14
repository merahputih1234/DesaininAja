<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\PaymentConfirmation;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private LedgerService $ledger) {}

    public function admin(): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $today = now()->toDateString();

        $activeOrdersQuery = Order::whereNotIn('status', ['selesai', 'dibatalkan']);

        $historyOrdersQuery = Order::query()->where(fn ($q) => $q
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->orWhere('is_historical', true));

        return view('dashboard.admin', [
            'summary'            => $this->ledger->summary(),
            'monthSummary'       => $this->ledger->summary($monthStart, $today),
            'activeOrderCount'   => (clone $activeOrdersQuery)->count(),
            'newRequestCount'    => OrderRequest::where('status', 'baru')->count(),
            'pendingTxnCount'    => FinancialTransaction::where('status', 'pending')->count(),
            'pendingQrisCount'   => PaymentConfirmation::where('status', 'pending')->count(),
            'upcomingOrders'     => (clone $activeOrdersQuery)
                ->with(['customer', 'designer'])
                ->orderByRaw('deadline_at IS NULL')
                ->orderBy('deadline_at')
                ->limit(5)
                ->get(),
            'historyOrders'      => (clone $historyOrdersQuery)
                ->with(['customer', 'designer'])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get(),
            'historyOrderCount'  => (clone $historyOrdersQuery)->count(),
            'recentTransactions' => $this->recentTransactions(5),
            'sevenDaysRevenue'   => $this->sevenDaysRevenue(),
        ]);
    }

    public function bendahara(): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $today = now()->toDateString();

        $activeOrdersQuery = Order::whereNotIn('status', ['selesai', 'dibatalkan']);

        return view('dashboard.bendahara', [
            'summary'            => $this->ledger->summary(),
            'monthSummary'       => $this->ledger->summary($monthStart, $today),
            'activeOrderCount'   => (clone $activeOrdersQuery)->count(),
            'pendingTxnCount'    => FinancialTransaction::where('status', 'pending')->count(),
            'pendingQrisCount'   => PaymentConfirmation::where('status', 'pending')->count(),
            'upcomingOrders'     => (clone $activeOrdersQuery)
                ->with(['customer', 'designer'])
                ->orderByRaw('deadline_at IS NULL')
                ->orderBy('deadline_at')
                ->limit(5)
                ->get(),
            'recentTransactions' => $this->recentTransactions(6),
        ]);
    }

    public function karyawan(Request $request): View
    {
        $user = $request->user();
        $visibleOrders = Order::visibleTo($user);
        $activeOrdersQuery = (clone $visibleOrders)->whereNotIn('status', ['selesai', 'dibatalkan']);

        $activeOrders = (clone $activeOrdersQuery)
            ->with('customer')
            ->orderByRaw('deadline_at IS NULL')
            ->orderBy('deadline_at')
            ->get();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $weekEnd = now()->addDays(7)->endOfDay();

        $dueThisWeekCount = (clone $activeOrdersQuery)
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $weekEnd)
            ->count();

        $doneThisMonthCount = (clone $visibleOrders)
            ->where('status', 'selesai')
            ->whereBetween('updated_at', [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59'])
            ->count();

        $activeOrderCount = $activeOrders->count();
        $totalThisMonthCount = $doneThisMonthCount + $activeOrderCount;

        $readyOrders = (clone $visibleOrders)
            ->whereIn('status', ['menunggu_pelunasan', 'selesai'])
            ->with('customer')
            ->orderByRaw("CASE WHEN status = 'menunggu_pelunasan' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get();

        $kanbanOrders = [
            'desain' => $activeOrders->whereIn('status', [
                'calon_pesanan', 'menunggu_konfirmasi', 'menunggu_dp', 'menunggu_pengerjaan', 'sedang_dikerjakan',
            ])->take(4)->values(),
            'revisi' => $activeOrders->whereIn('status', [
                'menunggu_qc', 'menunggu_revisi',
            ])->take(4)->values(),
            'siap_kirim' => $readyOrders,
        ];

        $allCardIds = collect($kanbanOrders)->flatten(1)->pluck('id')->unique()->values();
        $orderTitles = $allCardIds->isEmpty()
            ? collect()
            : DB::table('order_items as oi')
                ->join('services as s', 's.id', '=', 'oi.service_id')
                ->whereIn('oi.order_id', $allCardIds)
                ->orderBy('oi.id')
                ->get(['oi.order_id', 's.name'])
                ->groupBy('order_id')
                ->map(fn ($rows) => $rows->first()->name . ($rows->count() > 1 ? ' +' . ($rows->count() - 1) : ''));

        $myExpenses = DB::table('financial_transactions as f')
            ->leftJoin('expense_categories as e', 'e.id', '=', 'f.expense_category_id')
            ->where('f.created_by', $user->id)
            ->orderByDesc('f.id')
            ->select('f.*', 'e.name as expense_name')
            ->limit(5)
            ->get();

        $expenseCounts = FinancialTransaction::where('created_by', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard.karyawan', [
            'activeOrderCount'    => $activeOrderCount,
            'doneOrderCount'      => (clone $visibleOrders)->where('status', 'selesai')->count(),
            'dueThisWeekCount'    => $dueThisWeekCount,
            'doneThisMonthCount'  => $doneThisMonthCount,
            'totalThisMonthCount' => $totalThisMonthCount,
            'kanbanOrders'        => $kanbanOrders,
            'orderTitles'         => $orderTitles,
            'upcomingOrders'      => $activeOrders->take(5),
            'myExpenses'          => $myExpenses,
            'expenseCounts'       => $expenseCounts,
        ]);
    }

    private function recentTransactions(int $limit)
    {
        return DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->leftJoin('expense_categories as e', 'e.id', '=', 'f.expense_category_id')
            ->leftJoin('orders as o', 'o.id', '=', 'f.order_id')
            ->orderByRaw('f.transaction_date IS NULL')
            ->orderByDesc('f.transaction_date')
            ->orderByDesc('f.id')
            ->select('f.*', 'c.name as category_name', 'e.name as expense_name', 'o.order_no')
            ->limit($limit)
            ->get();
    }

    /** Pendapatan bersih 7 hari terakhir (harian), dihitung konsisten dengan LedgerService. */
    private function sevenDaysRevenue(): array
    {
        $end = now()->startOfDay();
        $start = (clone $end)->subDays(6);

        $rows = DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->where('f.status', 'approved')
            ->where('c.is_revenue', true)
            ->whereDate('f.transaction_date', '>=', $start->toDateString())
            ->whereDate('f.transaction_date', '<=', $end->toDateString())
            ->selectRaw("DATE(f.transaction_date) as d, SUM(CASE WHEN f.direction = 'in' THEN f.amount ELSE -f.amount END) as net")
            ->groupBy('d')
            ->pluck('net', 'd');

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $days = [];
        $max = 0;

        for ($i = 0; $i < 7; $i++) {
            $date = (clone $start)->addDays($i);
            $key = $date->toDateString();
            $amount = max(0, (int) ($rows[$key] ?? 0));
            $max = max($max, $amount);
            $days[] = [
                'date'      => $key,
                'label'     => $dayNames[$date->dayOfWeek],
                'amount'    => $amount,
                'is_today'  => $i === 6,
            ];
        }

        foreach ($days as &$day) {
            $day['height_pct'] = $max > 0
                ? max(12, (int) round(($day['amount'] / $max) * 100))
                : 14;
            $day['is_peak'] = $max > 0 && $day['amount'] === $max;
        }
        unset($day);

        return [
            'days' => $days,
            'max'  => $max,
            'sum'  => array_sum(array_column($days, 'amount')),
        ];
    }
}
