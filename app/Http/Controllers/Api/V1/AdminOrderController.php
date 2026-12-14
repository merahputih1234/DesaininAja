<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\PaymentConfirmation;
use App\Services\AuditLogger;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminOrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function lookups(): JsonResponse
    {
        return response()->json([
            'customers' => DB::table('customers')
                ->whereNull('deleted_at')
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'segment']),
            'services' => DB::table('services')
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->where('is_addon', false)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'price_min', 'price_max']),
            'designers' => $this->orders->designers()->map(fn ($designer) => [
                'id' => $designer->id,
                'name' => $designer->user_name,
                'position' => $designer->position,
            ]),
            'segments' => OrderRequest::CUSTOMER_TYPES,
            'statuses' => collect(OrderService::STATUSES)
                ->only(OrderService::INITIAL_STATUSES),
        ]);
    }

    public function editData(Order $order): JsonResponse
    {
        $order->load('customer:id,name,phone,segment');

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'status' => $order->status,
                'customer_id' => $order->customer_id,
                'customer_name' => $order->customer?->name,
                'customer_phone' => $order->customer?->phone,
                'customer_segment' => $order->customer?->segment,
                'designer_id' => $order->designer_id,
                'deadline' => $order->deadline_at?->toDateString(),
                'brief' => $order->brief,
                'is_express' => $order->is_express,
                'dp_amount' => $order->dp_amount,
            ],
            'items' => $this->orders->itemsOf($order->id)
                ->map(fn ($item) => [
                    'service_id' => (int) $item->service_id,
                    'service_name' => $item->service_name,
                    'qty' => (int) $item->qty,
                    'unit_price' => (int) $item->unit_price,
                    'description' => $item->description,
                    'is_addon' => (bool) $item->is_express,
                ])
                ->values(),
            'items_editable' => $this->orders->itemsEditable($order),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, true);
        $token = 'order-create:'.$data['_once'];

        if (! Cache::add($token, 1, now()->addMinutes(30))) {
            return response()->json([
                'message' => 'Formulir ini sudah diproses. Muat ulang daftar pesanan.',
            ], 409);
        }

        try {
            $from = ! empty($data['from_request'])
                ? OrderRequest::findOrFail($data['from_request'])
                : null;
            $order = $this->orders->create($data, $request->user(), $from);
        } catch (ValidationException $exception) {
            Cache::forget($token);
            throw $exception;
        }

        $order->load(['customer:id,name', 'designer.user:id,name']);

        return response()->json(OrderController::present($order, $request->user()), 201);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $data = $this->validated($request, false);
        $order = $this->orders->update($order, $data, $request->user());
        $order->load(['customer:id,name', 'designer.user:id,name']);

        return response()->json(OrderController::present($order, $request->user()));
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        $before = $order->only(['order_no', 'customer_id', 'status', 'total_price', 'is_historical']);
        $orderNo = $order->order_no;

        DB::transaction(function () use ($order, $before, $request) {
            PaymentConfirmation::where('order_id', $order->id)
                ->where('status', 'pending')
                ->delete();
            AdminNotification::where('order_id', $order->id)->delete();
            $order->delete();
            AuditLogger::log('order.deleted', $order, $before, null, $request->user()->id);
        });

        return response()->json(['message' => "Riwayat pesanan {$orderNo} berhasil dihapus."]);
    }

    public function clearHistory(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where(fn ($query) => $query
                ->whereIn('status', ['selesai', 'dibatalkan'])
                ->orWhere('is_historical', true))
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['deleted' => 0, 'message' => 'Tidak ada riwayat pesanan yang perlu dihapus.']);
        }

        DB::transaction(function () use ($orders, $request) {
            $ids = $orders->modelKeys();
            PaymentConfirmation::whereIn('order_id', $ids)
                ->where('status', 'pending')
                ->delete();
            AdminNotification::whereIn('order_id', $ids)->delete();

            foreach ($orders as $order) {
                $before = $order->only(['order_no', 'status', 'total_price', 'is_historical']);
                $order->delete();
                AuditLogger::log('order.deleted', $order, $before, ['bulk' => true], $request->user()->id);
            }
        });

        return response()->json([
            'deleted' => $orders->count(),
            'message' => "{$orders->count()} riwayat pesanan berhasil dihapus.",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        $withItems = $creating || is_array($request->input('items'));
        if ($withItems) {
            $request->merge([
                'items' => collect($request->input('items', []))
                    ->filter(fn ($item) => is_array($item) && filled($item['service_id'] ?? null))
                    ->values()
                    ->all(),
            ]);
        }

        $rules = [
            'designer_id' => ['nullable', 'integer', 'exists:employees,id'],
            'deadline' => $creating ? ['nullable', 'date', 'after_or_equal:today'] : ['nullable', 'date'],
            'brief' => ['nullable', 'string', 'max:2000'],
            'is_express' => ['nullable', 'boolean'],
            'dp_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];

        if ($creating) {
            $rules += [
                'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
                'new_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
                'new_phone' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
                'new_segment' => ['nullable', Rule::in(array_keys(OrderRequest::CUSTOMER_TYPES))],
                'status' => ['required', Rule::in(OrderService::INITIAL_STATUSES)],
                '_once' => ['required', 'string', 'max:64'],
                'from_request' => ['nullable', 'integer', 'exists:order_requests,id'],
            ];
        }

        if ($withItems) {
            $rules += [
                'items' => ['required', 'array', 'min:1', 'max:10'],
                'items.*.service_id' => [
                    'required',
                    'integer',
                    Rule::exists('services', 'id')->whereNull('deleted_at')->where('is_addon', false),
                ],
                'items.*.qty' => ['required', 'integer', 'min:1', 'max:100'],
                'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:100000000'],
                'items.*.description' => ['nullable', 'string', 'max:255'],
            ];
        }

        $data = $request->validate($rules, [
            'items.required' => 'Pilih minimal satu layanan.',
            'new_name.required_without' => 'Pilih pelanggan atau isi nama pelanggan baru.',
            'new_phone.regex' => 'Nomor WhatsApp harus diawali 08, 62, atau +62.',
        ]);

        return $data;
    }
}
