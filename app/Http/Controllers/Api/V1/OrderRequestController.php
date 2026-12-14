<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OrderRequest;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = OrderRequest::query()->with('handler:id,name')->latest();
        if (is_string($status) && array_key_exists($status, OrderRequest::STATUSES)) {
            $query->where('status', $status);
        }

        return $query->paginate(20)->through(fn (OrderRequest $r) => self::present($r));
    }

    public function show(OrderRequest $orderRequest): JsonResponse
    {
        $orderRequest->load('handler:id,name');

        return response()->json(self::present($orderRequest));
    }

    public function update(Request $request, OrderRequest $orderRequest): JsonResponse
    {
        abort_if($orderRequest->status === 'dijadikan_pesanan', 422, 'Permintaan ini sudah menjadi pesanan.');

        $data = $request->validate([
            'status'     => ['required', Rule::in(['baru', 'dihubungi', 'ditolak'])],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $orderRequest->update([...$data, 'handled_by' => $request->user()->id, 'handled_at' => now()]);
        $orderRequest->load('handler:id,name');

        return response()->json(self::present($orderRequest));
    }

    /** Membuat draft balasan WA atau ringkasan brief via Gemini AI (hanya draft, tidak disimpan otomatis). */
    public function aiDraft(Request $request, OrderRequest $orderRequest, GeminiService $gemini): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['reply', 'summary'])],
        ]);

        try {
            $draft = $gemini->draftForOrderRequest($orderRequest, $data['kind']);

            return response()->json(['draft' => $draft]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    public static function present(OrderRequest $r): array
    {
        return [
            'id'             => $r->id,
            'request_no'     => $r->request_no,
            'name'           => $r->name,
            'customer_type'  => $r->customer_type,
            'whatsapp'       => $r->whatsapp,
            'email'          => $r->email,
            'service_name'   => $r->service_name,
            'is_express'     => (bool) $r->is_express,
            'deadline'       => $r->deadline?->toDateString(),
            'brief'          => $r->brief,
            'reference_link' => $r->reference_link,
            'status'         => $r->status,
            'admin_note'     => $r->admin_note,
            'order_id'       => $r->order_id,
            'created_at'     => $r->created_at?->toDateTimeString(),
            'handler_name'   => $r->handler?->name,
            'handled_at'     => $r->handled_at?->toDateTimeString(),
        ];
    }
}
