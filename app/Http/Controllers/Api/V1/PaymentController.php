<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Services\AuditLogger;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    private function present(Payment $p, Order $o, bool $duplicate = false): array
    {
        $paid = $this->payments->paidAmount($o->id);

        return [
            'payment' => ['id' => $p->id, 'type' => $p->type, 'amount' => (int) $p->amount, 'received_at' => $p->received_at->toDateString(), 'method' => $p->method, 'status' => $p->status],
            'paid' => $paid, 'remaining' => max(0, (int) $o->total_price - $paid), 'order_status' => $o->fresh()->status,
            'duplicate' => $duplicate,
        ];
    }

    /** Header Idempotency-Key mencegah pembayaran ganda saat aplikasi mengirim ulang permintaan yang sama. */
    public function store(Request $request, int $order): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'bendahara'), 403);
        $o = Order::findOrFail($order);

        $idem = (string) $request->header('Idempotency-Key', '');
        $cacheKey = $idem !== '' ? 'api-payment:' . $user->id . ':' . hash('sha256', $idem) : null;
        if ($cacheKey && ($existing = Cache::get($cacheKey)) && ($p = Payment::find($existing))) {
            return response()->json($this->present($p, $o, true), 200);
        }

        $data = $request->validate([
            'type'        => ['required', Rule::in(array_keys(PaymentService::TYPES))],
            'amount'      => ['required', 'integer', 'min:1', 'max:100000000'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'method'      => ['required', Rule::in(array_keys(PaymentService::METHODS))],
            'proof'       => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], ['proof.max' => 'Ukuran bukti maksimal 5 MB.', 'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.']);

        $payment = $this->payments->record($o, $data, $user, $request->file('proof'));
        if ($cacheKey) {
            Cache::put($cacheKey, $payment->id, now()->addDay());
        }

        return response()->json($this->present($payment, $o), 201);
    }

    public function reverse(Request $request, int $payment): JsonResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $p = Payment::findOrFail($payment);
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        $p = $this->payments->reverse($p, $request->user(), $data['reason']);

        return response()->json($this->present($p, Order::findOrFail($p->order_id)));
    }

    public function proof(Request $request, int $payment): StreamedResponse
    {
        abort_unless($request->user()->hasRole('admin', 'bendahara'), 403);
        $p = Payment::findOrFail($payment);
        abort_unless($p->proof_path && Storage::disk('local')->exists($p->proof_path), 404);

        return Storage::disk('local')->response($p->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function approveConfirmation(Request $request, int $confirmation): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'bendahara'), 403);

        $conf = PaymentConfirmation::findOrFail($confirmation);
        if ($conf->status !== 'pending') {
            throw ValidationException::withMessages(['payment' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.']);
        }

        $order = Order::findOrFail($conf->order_id);

        $payment = DB::transaction(function () use ($conf, $order, $user) {
            $locked = PaymentConfirmation::whereKey($conf->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Konfirmasi ini sudah diproses.']);
            }

            $payment = $this->payments->record($order, [
                'type'        => $locked->type,
                'amount'      => (int) $locked->amount,
                'received_at' => $locked->created_at->toDateString(),
                'method'      => 'qris',
            ], $user, null, $locked->proof_path);

            $locked->update([
                'status'      => 'approved',
                'payment_id'  => $payment->id,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            AuditLogger::log('payment_confirmation.approved', $locked, ['status' => 'pending'], [
                'status' => 'approved', 'payment_id' => $payment->id, 'via' => 'api',
            ], $user->id);

            return $payment;
        });

        return response()->json([
            'message' => 'Konfirmasi QRIS disetujui dan dicatat ke kas.',
            'payment_id' => $payment->id,
        ]);
    }

    public function rejectConfirmation(Request $request, int $confirmation): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'bendahara'), 403);

        $conf = PaymentConfirmation::findOrFail($confirmation);
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($conf->status !== 'pending') {
            throw ValidationException::withMessages(['payment' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.']);
        }

        $conf->update([
            'status'           => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
            'reviewed_by'      => $user->id,
            'reviewed_at'      => now(),
        ]);

        AuditLogger::log('payment_confirmation.rejected', $conf, ['status' => 'pending'], [
            'status' => 'rejected', 'reason' => $data['rejection_reason'], 'via' => 'api',
        ], $user->id);

        return response()->json([
            'message' => 'Konfirmasi pembayaran ditolak.',
        ]);
    }

    public function confirmationProof(Request $request, int $confirmation): StreamedResponse
    {
        abort_unless($request->user()->hasRole('admin', 'bendahara'), 403);
        $conf = PaymentConfirmation::findOrFail($confirmation);
        abort_unless($conf->proof_path && Storage::disk('local')->exists($conf->proof_path), 404);

        return Storage::disk('local')->response($conf->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
