<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentConfirmation;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\AuditLogger;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Alur kerja pesanan untuk aplikasi: status, revisi, berkas, dan ringkasan pembayaran. */
class OrderFlowController extends Controller
{
    private const FILE_TYPES = ['brief' => 'Brief', 'design' => 'Desain', 'final' => 'File final'];

    public function __construct(private OrderService $orders, private PaymentService $payments) {}

    private function find(Request $request, int $id): Order
    {
        return Order::visibleTo($request->user())->findOrFail($id); // pesanan orang lain = 404
    }

    private function uploadTypes(User $user, Order $order): array
    {
        if ($this->orders->isTerminal($order->status)) {
            return [];
        }
        if ($user->hasRole('admin')) {
            return array_keys(self::FILE_TYPES);
        }

        return $user->hasRole('karyawan') && (int) $order->designer_id === (int) $user->employee?->id ? ['design'] : [];
    }

    private function header(Order $order, User $user): array
    {
        return [
            'id' => $order->id, 'order_no' => $order->order_no, 'status' => $order->status,
            'status_label' => OrderService::STATUSES[$order->status] ?? $order->status,
            'revision_count' => (int) $order->revision_count, 'max_revisions' => OrderService::MAX_REVISIONS,
            'allowed_next' => collect($this->orders->allowedNext($order, $user))
                ->map(fn ($s) => ['status' => $s, 'label' => OrderService::STATUSES[$s]])->values(),
        ];
    }

    public function workflow(Request $request, int $order): JsonResponse
    {
        $user = $request->user();
        $o = $this->find($request, $order);
        $finance = $user->hasRole('admin', 'bendahara');
        $paid = $finance ? $this->payments->paidAmount($o->id) : 0;

        if ($finance && empty($o->public_token)) {
            $o->public_token = Str::random(32);
            $o->saveQuietly();
        }

        return response()->json([
            'order' => $this->header($o, $user),
            'revisions' => DB::table('order_revisions')->where('order_id', $o->id)->orderBy('number')
                ->get(['number', 'notes', 'requested_at', 'resolved_at']),
            'files' => DB::table('order_files as f')->leftJoin('users as u', 'u.id', '=', 'f.uploaded_by')
                ->where('f.order_id', $o->id)->orderByDesc('f.id')
                ->get(['f.id', 'f.type', 'f.original_name as name', 'f.mime', 'f.size', 'f.created_at', 'f.uploaded_by as uploaded_by_id', 'u.name as uploaded_by'])
                ->map(fn ($file) => [
                    'id' => $file->id,
                    'type' => $file->type,
                    'name' => $file->name,
                    'mime' => $file->mime,
                    'size' => (int) $file->size,
                    'created_at' => $file->created_at,
                    'uploaded_by' => $file->uploaded_by,
                    'can_delete' => ! $this->orders->isTerminal($o->status)
                        && ($user->hasRole('admin') || (int) $file->uploaded_by_id === (int) $user->id),
                ]),
            'upload_types' => $this->uploadTypes($user, $o),
            // Informasi pembayaran TIDAK PERNAH dikirim ke karyawan.
            'payments' => $finance ? [
                'total' => (int) $o->total_price,
                'paid' => $paid,
                'remaining' => max(0, (int) $o->total_price - $paid),
                'dp_amount' => $o->effectiveDpAmount(),
                'public_payment_url' => $o->public_token ? route('public.order.token', $o->public_token) : null,
                'can_record' => $o->status !== 'dibatalkan' && (int) $o->total_price > $paid,
                'can_reverse' => $user->hasRole('admin'),
                'items' => DB::table('payments')->where('order_id', $o->id)->orderBy('id')
                    ->get(['id', 'type', 'amount', 'received_at', 'method', 'status', 'proof_path'])
                    ->map(fn ($p) => ['id' => $p->id, 'type' => $p->type, 'amount' => (int) $p->amount, 'received_at' => $p->received_at,
                        'method' => $p->method, 'status' => $p->status, 'has_proof' => (bool) $p->proof_path]),
                'confirmations' => PaymentConfirmation::where('order_id', $o->id)
                    ->with('reviewer:id,name')
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn (PaymentConfirmation $c) => [
                        'id' => $c->id,
                        'type' => $c->type,
                        'amount' => (int) $c->amount,
                        'status' => $c->status,
                        'payer_name' => $c->payer_name,
                        'payer_note' => $c->payer_note,
                        'rejection_reason' => $c->rejection_reason,
                        'created_at' => $c->created_at?->toIso8601String(),
                        'has_proof' => (bool) $c->proof_path,
                        'reviewed_by' => $c->reviewer?->name,
                    ])->values(),
            ] : null,
        ]);
    }

    public function transition(Request $request, int $order): JsonResponse
    {
        $o = $this->find($request, $order);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(OrderService::STATUSES))],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $o = $this->orders->transition($o, $data['status'], $request->user(), $data['reason'] ?? null, $data['notes'] ?? null);

        return response()->json(['order' => $this->header($o, $request->user())]);
    }

    public function upload(Request $request, int $order): JsonResponse
    {
        $user = $request->user();
        $o = $this->find($request, $order);
        $allowed = $this->uploadTypes($user, $o);
        abort_if($allowed === [], 403, 'Anda tidak bisa mengunggah berkas ke pesanan ini.');

        $data = $request->validate([
            'type' => ['required', Rule::in($allowed)],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,zip', 'max:20480'],
        ], ['file.max' => 'Ukuran berkas maksimal 20 MB.', 'file.mimes' => 'Berkas harus berupa JPG, PNG, WEBP, PDF, atau ZIP.']);

        $file = $request->file('file');
        $path = $file->store("order-files/{$o->id}", 'local'); // disk privat
        $id = DB::table('order_files')->insertGetId([
            'order_id' => $o->id, 'uploaded_by' => $user->id, 'type' => $data['type'], 'path' => $path,
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
            'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditLogger::log('order_file.uploaded', $o, null, ['file_id' => $id, 'type' => $data['type'], 'via' => 'api'], $user->id);
        AdminNotificationService::fileUploaded($o, $data['type'], $file->getClientOriginalName(), $user);

        return response()->json(['file' => ['id' => $id, 'type' => $data['type'], 'name' => basename($file->getClientOriginalName()), 'size' => $file->getSize()]], 201);
    }

    public function download(Request $request, int $order, int $file): StreamedResponse
    {
        $o = $this->find($request, $order);
        $row = DB::table('order_files')->where('order_id', $o->id)->where('id', $file)->first();
        abort_unless($row && Storage::disk('local')->exists($row->path), 404);

        return Storage::disk('local')->download($row->path, $row->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function destroyFile(Request $request, int $order, int $file): JsonResponse
    {
        $user = $request->user();
        $o = $this->find($request, $order);
        $row = DB::table('order_files')->where('order_id', $o->id)->where('id', $file)->first();
        abort_unless($row, 404);
        abort_unless($user->hasRole('admin') || (int) $row->uploaded_by === (int) $user->id, 403);
        abort_if($this->orders->isTerminal($o->status), 403, 'Pesanan sudah selesai atau dibatalkan.');

        Storage::disk('local')->delete($row->path);
        DB::table('order_files')->where('id', $row->id)->delete();
        AuditLogger::log('order_file.deleted', $o, [
            'file_id' => $row->id,
            'type' => $row->type,
            'name' => $row->original_name,
        ], null, $user->id);

        return response()->json(['message' => 'Berkas dihapus.']);
    }
}
