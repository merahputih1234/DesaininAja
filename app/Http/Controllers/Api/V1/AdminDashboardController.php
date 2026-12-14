<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function __construct(private LedgerService $ledger) {}

    /** Ringkasan jumlah pesanan berjalan dan permintaan web baru untuk kartu dashboard admin. */
    public function index(): JsonResponse
    {
        return response()->json([
            'ordersRunning' => Order::whereNotIn('status', ['selesai', 'dibatalkan'])->count(),
            'newRequests'   => OrderRequest::where('status', 'baru')->count(),
        ]);
    }

    /** Ringkasan statistik dashboard khusus admin. */
    public function stats(Request $request): JsonResponse
    {
        $today = today()->toDateString();

        return response()->json([
            'total_users'    => User::count(),
            'total_orders'   => Order::count(),
            'pending_orders' => Order::whereNotIn('status', ['selesai', 'dibatalkan'])->count(),
            'revenue_today'  => $this->ledger->summary($today, $today)['revenue'],
        ]);
    }
}
