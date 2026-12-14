<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\PaymentConfirmation;
use App\Services\LedgerService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private LedgerService $ledger) {}

    /** Ringkasan beranda aplikasi. Angka keuangan hanya untuk admin dan bendahara. */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $finance = $user->hasRole('admin', 'bendahara');
        $role = $user->hasRole('admin') ? 'admin' : ($user->hasRole('bendahara') ? 'bendahara' : 'karyawan');

        $open = Order::visibleTo($user)->whereNotIn('status', ['selesai', 'dibatalkan']);
        $next = (clone $open)->whereNotNull('deadline_at')->orderBy('deadline_at')->first();

        return response()->json([
            'role'   => $role,
            'orders' => [
                'open'          => (clone $open)->count(),
                'by_status'     => Order::visibleTo($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n) => (int) $n),
                'next_deadline' => $next?->deadline_at?->toDateString(),
                'next_order_id' => $next?->id,
            ],
            'finance' => $finance ? $this->ledger->summary() + [
                'pending_submissions'        => FinancialTransaction::where('status', 'pending')->count(),
                'pending_qris_confirmations' => PaymentConfirmation::where('status', 'pending')->count(),
                'unpaid_orders'              => $this->unpaidOrders(),
            ] : null,
            'web_requests_new'        => $role === 'admin' ? OrderRequest::where('status', 'baru')->count() : null,
            'unread_notifications'    => $role === 'admin' ? AdminNotification::unread()->count() : null,
            'my_submissions_pending'  => $role === 'karyawan' ? FinancialTransaction::where('created_by', $user->id)->where('status', 'pending')->count() : null,
        ]);
    }

    /** Daftar pilihan untuk formulir di aplikasi. */
    public function lookups(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'order_statuses'   => OrderService::STATUSES,
            'payment_types'    => PaymentService::TYPES,
            'payment_methods'  => PaymentService::METHODS,
            'expense_kinds'    => $user->hasRole('admin')
                ? ['expense' => 'Pengeluaran', 'capital_in' => 'Tambahan modal', 'owner_withdrawal' => 'Penarikan pemilik']
                : ['expense' => 'Pengeluaran'],
            'expense_categories' => DB::table('expense_categories')->orderBy('name')->get(['id', 'name']),
            'max_revisions'    => OrderService::MAX_REVISIONS,
        ]);
    }

    private function unpaidOrders(): int
    {
        return DB::table('orders as o')->whereNull('o.deleted_at')->whereNotIn('o.status', ['selesai', 'dibatalkan'])
            ->whereRaw("o.total_price > COALESCE((SELECT SUM(CASE WHEN f.direction = 'in' THEN f.amount ELSE -f.amount END)
                FROM financial_transactions f JOIN transaction_categories c ON c.id = f.category_id
                WHERE f.order_id = o.id AND f.status = 'approved' AND (c.is_revenue = true OR c.code = 'refund')), 0)")
            ->count();
    }
}
