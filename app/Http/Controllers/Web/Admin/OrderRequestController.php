<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderRequest;
use App\Services\AuditLogger;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OrderRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = OrderRequest::query()->latest();
        if ($status && array_key_exists($status, OrderRequest::STATUSES)) {
            $query->where('status', $status);
        }

        return view('admin.requests.index', [
            'requests' => $query->paginate(20)->withQueryString(),
            'counts' => OrderRequest::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status,
        ]);
    }

    public function show(OrderRequest $orderRequest): View
    {
        return view('admin.requests.show', ['req' => $orderRequest->load('handler')]);
    }

    public function update(Request $request, OrderRequest $orderRequest): RedirectResponse
    {
        abort_if($orderRequest->status === 'dijadikan_pesanan', 422, 'Permintaan ini sudah menjadi pesanan.');

        $data = $request->validate([
            'status' => ['required', Rule::in(['baru', 'dihubungi', 'ditolak'])], // 'dijadikan_pesanan' diatur modul pesanan (Tahap 5)
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $orderRequest->update([...$data, 'handled_by' => $request->user()->id, 'handled_at' => now()]);

        return back()->with('status', 'Permintaan '.$orderRequest->request_no.' diperbarui.');
    }

    public function destroy(Request $request, OrderRequest $orderRequest): RedirectResponse
    {
        abort_unless($orderRequest->status === 'ditolak', 422, 'Hanya permintaan yang ditolak yang dapat dihapus.');

        $requestNo = $orderRequest->request_no;
        $before = $orderRequest->only([
            'request_no',
            'name',
            'whatsapp',
            'customer_type',
            'service_name',
            'status',
            'admin_note',
        ]);

        DB::transaction(function () use ($orderRequest, $before, $request) {
            $orderRequest->delete();
            AuditLogger::log(
                'order_request.deleted',
                $orderRequest,
                $before,
                null,
                $request->user()->id,
            );
        });

        return redirect()->route('admin.requests.index')
            ->with('status', "Permintaan {$requestNo} yang ditolak berhasil dihapus.");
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
}
