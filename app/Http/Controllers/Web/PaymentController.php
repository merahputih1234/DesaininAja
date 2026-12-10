<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function store(Request $request, int $order): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'bendahara'), 403);
        $order = Order::findOrFail($order);

        $data = $request->validate([
            'type'        => ['required', Rule::in(array_keys(PaymentService::TYPES))],
            'amount'      => ['required', 'integer', 'min:1', 'max:100000000'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'method'      => ['required', Rule::in(array_keys(PaymentService::METHODS))],
            'proof'       => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            '_once'       => ['required', 'string', 'max:64'],
        ], [
            'received_at.before_or_equal' => 'Tanggal diterima tidak boleh di masa depan.',
            'proof.max'                   => 'Ukuran bukti maksimal 5 MB.',
            'proof.mimes'                 => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
        ]);

        // Cegah pembayaran ganda karena klik dua kali atau kirim ulang.
        $token = 'payment-store:' . $data['_once'];
        if (! Cache::add($token, 1, now()->addMinutes(30))) {
            return redirect()->route('orders.show', $order->id)->with('status', 'Formulir ini sudah diproses. Cek daftar pembayaran.');
        }

        try {
            $payment = $this->payments->record($order, $data, $request->user(), $request->file('proof'));
        } catch (ValidationException $e) {
            Cache::forget($token);
            throw $e;
        }

        return redirect()->route('orders.show', $order->id)->with('status', PaymentService::TYPES[$payment->type] . ' Rp' . number_format($payment->amount, 0, ',', '.') . ' dicatat dan masuk ke kas.');
    }

    public function reverse(Request $request, int $payment): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $payment = Payment::findOrFail($payment);
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Alasan pembalikan wajib diisi.']);

        $this->payments->reverse($payment, $request->user(), $data['reason']);

        return redirect()->route('orders.show', $payment->order_id)->with('status', 'Pembayaran dibalik. Kas dan pendapatan sudah dikoreksi.');
    }

    public function proof(Request $request, int $payment): StreamedResponse
    {
        abort_unless($request->user()->hasRole('admin', 'bendahara'), 403);
        $payment = Payment::findOrFail($payment);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
