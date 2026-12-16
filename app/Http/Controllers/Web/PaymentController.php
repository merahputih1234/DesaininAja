<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Services\AuditLogger;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function store(Request $request, int $order): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'sekretaris', 'bendahara'), 403);
        abort_if($request->hasFile('proof') && ! $user->hasRole('admin'), 403, 'Hanya owner yang boleh menambahkan bukti pembayaran.');
        $order = Order::findOrFail($order);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(PaymentService::TYPES))],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(PaymentService::METHODS))],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            '_once' => ['required', 'string', 'max:64'],
        ], [
            'received_at.before_or_equal' => 'Tanggal diterima tidak boleh di masa depan.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
        ]);

        // Cegah pembayaran ganda karena klik dua kali atau kirim ulang.
        $token = 'payment-store:'.$data['_once'];
        if (! Cache::add($token, 1, now()->addMinutes(30))) {
            return redirect()->route('orders.show', $order->id)->with('status', 'Formulir ini sudah diproses. Cek daftar pembayaran.');
        }

        try {
            $payment = $this->payments->record($order, $data, $user, $request->file('proof'));
        } catch (ValidationException $e) {
            Cache::forget($token);
            throw $e;
        }

        return redirect()->route('orders.show', $order->id)->with('status', PaymentService::TYPES[$payment->type].' Rp'.number_format($payment->amount, 0, ',', '.').' dicatat dan masuk ke kas.');
    }

    public function attachProof(Request $request, int $payment): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403, 'Hanya owner yang boleh menambahkan bukti pembayaran.');
        $payment = Payment::findOrFail($payment);
        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'proof.required' => 'Pilih berkas bukti pembayaran.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
        ]);
        $proof = $data['proof'] ?? null;
        if (! $proof instanceof UploadedFile) {
            throw ValidationException::withMessages(['proof' => 'Berkas bukti pembayaran tidak valid.']);
        }

        $payment = $this->payments->attachProof($payment, $proof, $request->user());

        return redirect()->route('orders.show', $payment->order_id)->with('status', 'Bukti pembayaran berhasil ditambahkan.');
    }

    public function approveConfirmation(Request $request, int $confirmation): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris', 'bendahara'), 403);

        $conf = PaymentConfirmation::findOrFail($confirmation);
        if ($conf->status !== 'pending') {
            return redirect()->route('orders.show', $conf->order_id)->withErrors([
                'payment' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.',
            ]);
        }

        $order = Order::findOrFail($conf->order_id);

        $payment = DB::transaction(function () use ($conf, $order, $request) {
            $locked = PaymentConfirmation::whereKey($conf->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Konfirmasi ini sudah diproses.']);
            }

            $payment = $this->payments->record($order, [
                'type' => $locked->type,
                'amount' => (int) $locked->amount,
                'received_at' => $locked->created_at->toDateString(),
                'method' => 'qris',
            ], $request->user(), null, $locked->proof_path);

            $locked->update([
                'status' => 'approved',
                'payment_id' => $payment->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            AuditLogger::log('payment_confirmation.approved', $locked, ['status' => 'pending'], [
                'status' => 'approved', 'payment_id' => $payment->id,
            ], $request->user()->id);

            return $payment;
        });

        return redirect()->route('orders.show', $order->id)->with(
            'status',
            'Konfirmasi QRIS ('.PaymentService::TYPES[$payment->type].' Rp'.number_format($payment->amount, 0, ',', '.').') disetujui dan dicatat ke kas.'
        );
    }

    public function rejectConfirmation(Request $request, int $confirmation): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris', 'bendahara'), 403);
        $conf = PaymentConfirmation::findOrFail($confirmation);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar pelanggan tahu perbaikannya.',
        ]);

        if ($conf->status !== 'pending') {
            return redirect()->route('orders.show', $conf->order_id)->withErrors([
                'payment' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.',
            ]);
        }

        $conf->update([
            'status' => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AuditLogger::log('payment_confirmation.rejected', $conf, ['status' => 'pending'], [
            'status' => 'rejected', 'reason' => $data['rejection_reason'],
        ], $request->user()->id);

        return redirect()->route('orders.show', $conf->order_id)->with('status', 'Konfirmasi pembayaran ditolak. Pelanggan dapat mengirim ulang bukti yang benar.');
    }

    public function confirmationProof(Request $request, int $confirmation): StreamedResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris', 'bendahara'), 403);
        $conf = PaymentConfirmation::findOrFail($confirmation);
        abort_unless($conf->proof_path && Storage::disk('local')->exists($conf->proof_path), 404);

        return Storage::disk('local')->response($conf->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function reverse(Request $request, int $payment): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris'), 403);
        $payment = Payment::findOrFail($payment);
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Alasan pembalikan wajib diisi.']);

        $this->payments->reverse($payment, $request->user(), $data['reason']);

        return redirect()->route('orders.show', $payment->order_id)->with('status', 'Pembayaran dibalik. Kas dan pendapatan sudah dikoreksi.');
    }

    public function proof(Request $request, int $payment): StreamedResponse
    {
        abort_unless($request->user()->hasRole('admin', 'sekretaris', 'bendahara'), 403);
        $payment = Payment::findOrFail($payment);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
