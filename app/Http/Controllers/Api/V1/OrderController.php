<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);
        $user = $request->user();

        return Order::query()
            ->with(['customer:id,name', 'designer.user:id,name'])
            ->visibleTo($user)
            ->latest('ordered_at')->latest('id')
            ->paginate(20)
            ->through(fn (Order $o) => self::present($o, $user));
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('view', $order);
        $order->load(['customer:id,name', 'designer.user:id,name']);

        return response()->json(self::present($order, $request->user()));
    }

    public static function present(Order $o, User $user): array
    {
        $row = [
            'id' => $o->id,
            'order_no' => $o->order_no,
            'status' => $o->status,
            'ordered_at' => $o->ordered_at?->toDateString(),
            'deadline_at' => $o->deadline_at?->toIso8601String(),
            'customer' => $o->customer?->name,
            'designer' => $o->designer?->user?->name,
            'is_express' => $o->is_express,
            'revision_count' => $o->revision_count,
            'brief' => $o->brief,
        ];

        // Karyawan tidak boleh melihat data keuangan, termasuk harga pesanan.
        if ($user->hasRole('admin', 'bendahara')) {
            $row['total_price'] = $o->total_price;
        }

        return $row;
    }
}
