<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\PaymentConfirmation;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Services\AdminNotificationService;
use App\Services\AuditLogger;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\QrisService;
use App\Support\QrisSettings;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private PaymentService $payments,
        private QrisService $qris,
    ) {}

    /** Layanan aktif dari tabel services (dibaca defensif agar cocok dengan skema Tahap 2). */
    private function activeServices(): Collection
    {
        return DB::table('services')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where('is_addon', false)
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(function ($s) {
                $s->price_label = Site::priceRange($s->price_min, $s->price_max);
                $s->blurb = $s->description ?: Site::serviceBlurb($s->name);

                return $s;
            });
    }

    private function expressFee(): int
    {
        $express = DB::table('services')
            ->whereNull('deleted_at')->where('is_active', true)->where('is_addon', true)
            ->orderBy('sort_order')->first();

        return (int) ($express->price_min ?? config('desaininaja.express_fee'));
    }

    private function testimonials(): Collection
    {
        return Testimonial::where('is_published', true)->orderBy('id')->get();
    }

    public function home(): View
    {
        $testimonials = $this->testimonials();

        return view('public.home', [
            'services'     => $this->activeServices(),
            'expressFee'   => $this->expressFee(),
            'testimonial'  => $testimonials->first(),
            'testimonials' => $testimonials->take(2),
        ]);
    }

    public function about(): View { return view('public.about'); }

    public function services(): View
    {
        return view('public.services', ['services' => $this->activeServices(), 'expressFee' => $this->expressFee()]);
    }

    public function pricing(): View
    {
        return view('public.pricing', ['services' => $this->activeServices(), 'expressFee' => $this->expressFee()]);
    }

    public function portfolio(): View
    {
        return view('public.portfolio', [
            'items' => PortfolioItem::where('is_published', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function testimonialsPage(): View
    {
        return view('public.testimonials', ['testimonials' => $this->testimonials()]);
    }

    public function howToOrder(): View { return view('public.how-to-order'); }

    public function contact(): View { return view('public.contact'); }

    public function orderForm(Request $request): View
    {
        return view('public.order', [
            'services'   => $this->activeServices(),
            'expressFee' => $this->expressFee(),
            'selected'   => old('service_id', $request->integer('layanan') ?: null),
        ]);
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        // Honeypot: kolom tersembunyi yang hanya diisi bot. Pura-pura berhasil, tidak disimpan.
        if (filled($request->input('website'))) {
            return redirect()->route('public.order.success');
        }

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'whatsapp'       => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email'          => ['nullable', 'email', 'max:150'],
            'customer_type'  => ['required', Rule::in(array_keys(OrderRequest::CUSTOMER_TYPES))],
            'service_id'     => ['nullable', 'integer', Rule::exists('services', 'id')->whereNull('deleted_at')->where('is_active', true)->where('is_addon', false)],
            'is_express'     => ['nullable', 'boolean'],
            'deadline'       => ['nullable', 'date', 'after_or_equal:today'],
            'brief'          => ['required', 'string', 'min:20', 'max:2000'],
            'reference_link' => ['nullable', 'url', 'max:255'],
        ], [
            'whatsapp.regex'          => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.',
            'brief.min'               => 'Ceritakan kebutuhan desain minimal 20 karakter supaya kami bisa memperkirakan harga.',
            'deadline.after_or_equal' => 'Deadline tidak boleh tanggal yang sudah lewat.',
        ]);

        $orderRequest = DB::transaction(function () use ($data, $request) {
            $model = OrderRequest::create([
                ...$data,
                'whatsapp'     => Site::normalizePhone($data['whatsapp']),
                'is_express'   => (bool) ($data['is_express'] ?? false),
                'service_name' => isset($data['service_id']) ? DB::table('services')->where('id', $data['service_id'])->value('name') : null,
                'status'       => 'baru',
                'ip_address'   => $request->ip(),
            ]);
            // Nomor dari id: unik tanpa risiko balapan.
            $model->update(['request_no' => sprintf('WEB-%s-%05d', now()->format('Y'), $model->id)]);

            return $model;
        });

        session()->put('public_authorized_requests.' . $orderRequest->request_no, true);
        AdminNotificationService::orderRequestReceived($orderRequest);

        return redirect()->route('public.order.success')
            ->with('request_no', $orderRequest->request_no)
            ->with('auto_redirect_wa', true);
    }

    public function orderSuccess(): View
    {
        $requestNo = session('request_no');
        $orderRequest = $requestNo ? OrderRequest::where('request_no', $requestNo)->first() : null;
        $waMessage = $orderRequest ? $this->buildOrderWhatsappMessage($orderRequest) : null;
        $waUrl = $waMessage ? Site::whatsappUrl($waMessage) : null;

        return view('public.order-success', [
            'requestNo'      => $requestNo,
            'orderRequest'   => $orderRequest,
            'waMessage'      => $waMessage,
            'waUrl'          => $waUrl,
            'autoRedirectWa' => (bool) session('auto_redirect_wa', false) && $waUrl !== null,
        ]);
    }

    private function buildOrderWhatsappMessage(OrderRequest $req): string
    {
        $customerType = OrderRequest::CUSTOMER_TYPES[$req->customer_type] ?? $req->customer_type;
        $service = $req->service_name ?: 'Belum dipilih (mohon rekomendasi)';
        $express = $req->is_express ? 'Ya (Express)' : 'Tidak (Reguler)';
        $deadline = $req->deadline ? $req->deadline->translatedFormat('d F Y') : 'Fleksibel';
        $trackUrl = route('public.track', ['kode' => $req->request_no]);

        $lines = [
            'Halo DesaininAja, saya baru saja mengisi formulir pemesanan di website dan ingin menanyakan konfirmasi harga serta jadwal pengerjaannya:',
            '',
            "No. Permintaan: {$req->request_no}",
            "Nama: {$req->name}",
            "Kategori: {$customerType}",
            "Layanan: {$service}",
            "Express: {$express}",
            "Deadline: {$deadline}",
            'Brief: ' . trim($req->brief),
        ];

        if (! empty($req->reference_link)) {
            $lines[] = "Referensi: {$req->reference_link}";
        }

        $lines[] = '';
        $lines[] = "Link cek status: {$trackUrl}";
        $lines[] = 'Mohon infonya ya, terima kasih!';

        return implode("\n", $lines);
    }

    public function trackOrderForm(Request $request): View
    {
        return view('public.track', [
            'prefillCode' => old('kode', trim((string) $request->query('kode', ''))),
        ]);
    }

    public function trackOrderLookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode'     => ['required', 'string', 'max:40'],
            'whatsapp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'kode.required'  => 'Masukkan nomor permintaan (WEB-...) atau nomor pesanan (DA-...).',
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08, 62, atau +62.',
        ]);

        $code = strtoupper(trim($data['kode']));
        $phone = Site::normalizePhone($data['whatsapp']);

        if (str_starts_with($code, 'WEB-')) {
            $req = OrderRequest::where('request_no', $code)->first();
            if (! $req || Site::normalizePhone((string) $req->whatsapp) !== $phone) {
                throw ValidationException::withMessages([
                    'kode' => 'Nomor permintaan atau nomor WhatsApp tidak cocok.',
                ]);
            }

            if ($req->order_id && ($order = Order::find($req->order_id))) {
                $token = $this->ensureOrderPublicToken($order);

                return redirect()->route('public.order.token', $token);
            }

            session()->put('public_track_request', $req->request_no);
            session()->put('public_authorized_requests.' . $req->request_no, true);

            return redirect()->route('public.track.show', ['kode' => $req->request_no]);
        }

        $order = Order::with('customer')->where('order_no', $code)->first();
        if (! $order || ! $order->customer?->phone || Site::normalizePhone($order->customer->phone) !== $phone) {
            throw ValidationException::withMessages([
                'kode' => 'Nomor pesanan atau nomor WhatsApp tidak cocok.',
            ]);
        }

        $token = $this->ensureOrderPublicToken($order);

        return redirect()->route('public.order.token', $token);
    }

    public function trackOrderShow(Request $request): View|RedirectResponse
    {
        $code = strtoupper(trim((string) ($request->query('kode') ?: session('public_track_request', ''))));
        $authorized = $code !== '' && (
            session('public_track_request') === $code
            || session('public_authorized_requests.' . $code) === true
        );

        if (! $authorized) {
            return redirect()->route('public.track', ['kode' => $code ?: null]);
        }

        $req = OrderRequest::where('request_no', $code)->first();
        if (! $req) {
            return redirect()->route('public.track')->withErrors(['kode' => 'Permintaan tidak ditemukan.']);
        }

        if ($req->order_id && ($order = Order::find($req->order_id))) {
            $token = $this->ensureOrderPublicToken($order);

            return redirect()->route('public.order.token', $token);
        }

        return view('public.track-request', ['req' => $req]);
    }

    public function orderByToken(string $token): View
    {
        $order = Order::with('customer')->where('public_token', $token)->firstOrFail();

        return view('public.order-pay', $this->buildOrderPayData($order));
    }

    public function submitPaymentConfirmation(Request $request, string $token): RedirectResponse
    {
        $order = Order::where('public_token', $token)->firstOrFail();
        $payData = $this->buildOrderPayData($order);

        if (! $payData['canPayQris']) {
            return redirect()->route('public.order.token', $token)->withErrors([
                'proof' => 'Pesanan ini belum atau tidak sedang menerima pembayaran QRIS.',
            ]);
        }

        if ($payData['hasPendingConfirmation']) {
            return redirect()->route('public.order.token', $token)->withErrors([
                'proof' => 'Bukti pembayaran sebelumnya masih menunggu verifikasi admin.',
            ]);
        }

        $data = $request->validate([
            'payer_name' => ['required', 'string', 'max:100'],
            'notes'      => ['nullable', 'string', 'max:500'],
            'proof'      => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'payer_name.required' => 'Nama pengirim / pemilik akun e-wallet wajib diisi.',
            'proof.required'      => 'Unggah bukti pembayaran QRIS terlebih dahulu.',
            'proof.mimes'         => 'Bukti harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'proof.max'           => 'Ukuran bukti maksimal 5 MB.',
        ]);

        $storedPath = $request->file('proof')->store('proofs/confirmations', 'local');

        $conf = PaymentConfirmation::create([
            'order_id'     => $order->id,
            'type'         => $payData['payType'],
            'amount'       => $payData['payAmount'],
            'fee_amount'   => $payData['qrisTotals']['fee_amount'] ?? 0,
            'total_paid'   => $payData['qrisTotals']['total_amount'] ?? $payData['payAmount'],
            'method'       => 'qris',
            'qris_payload' => $payData['qrisPayload'],
            'payer_name'   => $data['payer_name'],
            'notes'        => $data['notes'] ?? null,
            'proof_path'   => $storedPath,
            'status'       => 'pending',
        ]);

        AuditLogger::log('payment_confirmation.submitted', $conf, null, [
            'order_no'   => $order->order_no,
            'type'       => $conf->type,
            'amount'     => $conf->amount,
            'total_paid' => $conf->total_paid,
            'payer_name' => $conf->payer_name,
        ]);
        AdminNotificationService::paymentConfirmationReceived($conf, $order);

        return redirect()->route('public.order.token', $token)->with(
            'status',
            'Bukti pembayaran berhasil dikirim! Admin kami akan memverifikasi mutasi QRIS Anda dan segera memproses pesanan.'
        );
    }

    private function ensureOrderPublicToken(Order $order): string
    {
        if (empty($order->public_token)) {
            $order->public_token = Str::random(32);
            $order->saveQuietly();
        }

        return $order->public_token;
    }

    /** @return array<string, mixed> */
    private function buildOrderPayData(Order $order): array
    {
        $items = $this->orders->itemsOf($order->id);
        $paid = $this->payments->paidAmount($order->id);
        $remaining = max(0, (int) $order->total_price - $paid);
        $dpAmount = $order->effectiveDpAmount();
        $confirmations = PaymentConfirmation::where('order_id', $order->id)->orderByDesc('id')->get();
        $hasPending = $confirmations->contains('status', 'pending');

        $priceConfirmed = (int) $order->total_price > 0
            && ! in_array($order->status, ['calon_pesanan', 'dibatalkan'], true);

        $payType = $paid === 0 ? 'dp' : 'pelunasan';
        $payAmount = $payType === 'dp' ? min($dpAmount, $remaining) : $remaining;

        $qrisReady = QrisSettings::isReady($this->qris);
        $canPayQris = $priceConfirmed && $remaining > 0 && $payAmount > 0 && $qrisReady && $order->status !== 'selesai';

        $qrisPayload = null;
        $qrisTotals = null;
        $qrisMeta = null;

        if ($canPayQris) {
            $static = QrisSettings::staticString();
            $qrisPayload = $this->qris->convertQRIS($static, $payAmount, QrisSettings::fee());
            $qrisTotals = $this->qris->calculateTotals(
                $payAmount,
                (string) QrisSettings::get('qris_fee_type', 'none'),
                (float) QrisSettings::get('qris_fee_value', '0')
            );
            $qrisMeta = $this->qris->parseQRIS($static);
        }

        $linkedRequest = OrderRequest::where('order_id', $order->id)->first();

        return [
            'order'                  => $order,
            'linkedRequest'          => $linkedRequest,
            'items'                  => $items,
            'paid'                   => $paid,
            'remaining'              => $remaining,
            'dpAmount'               => $dpAmount,
            'priceConfirmed'         => $priceConfirmed,
            'qrisReady'              => $qrisReady,
            'canPayQris'             => $canPayQris,
            'payType'                => $payType,
            'payLabel'               => $payType === 'dp' ? 'DP' : 'Pelunasan',
            'payAmount'              => $payAmount,
            'qrisPayload'            => $qrisPayload,
            'qrisTotals'             => $qrisTotals,
            'qrisMeta'               => $qrisMeta,
            'qrisInstructions'       => QrisSettings::get('qris_instructions', QrisSettings::DEFAULT_INSTRUCTIONS),
            'confirmations'          => $confirmations,
            'hasPendingConfirmation' => $hasPending,
        ];
    }
}
