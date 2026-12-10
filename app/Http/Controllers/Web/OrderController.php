<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const PHONE_REGEX = '/^(\+62|62|0)8[0-9]{7,12}$/';

    public function __construct(private OrderService $orders, private PaymentService $payments) {}

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin'), 403);
    }

    private function findVisible(Request $request, int $id): Order
    {
        return Order::visibleTo($request->user())->findOrFail($id); // pesanan orang lain = 404
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Order::visibleTo($user)->with('customer')->orderByDesc('ordered_at')->orderByDesc('id');
        if (is_string($status) && array_key_exists($status, OrderService::STATUSES)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(fn ($w) => $w->where('order_no', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")));
        }

        return view('orders.index', [
            'orders'       => $query->paginate(20)->withQueryString(),
            'counts'       => Order::visibleTo($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'designerName' => $this->orders->designers(false)->pluck('user_name', 'id'),
            'status'       => $status,
            'search'       => $search,
            'canSeePrice'  => $user->hasRole('admin', 'bendahara'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->adminOnly($request);
        $from = $request->integer('permintaan')
            ? OrderRequest::where('status', '!=', 'dijadikan_pesanan')->find($request->integer('permintaan'))
            : null;

        return $this->form(null, $from);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->adminOnly($request);
        $data = $this->validated($request, true, true);

        // Cegah pesanan ganda karena klik dua kali atau kirim ulang.
        $token = 'order-create:' . $data['_once'];
        if (! Cache::add($token, 1, now()->addMinutes(30))) {
            return redirect()->route('orders.index')->with('status', 'Formulir ini sudah diproses. Cek daftar pesanan.');
        }

        try {
            $from = ! empty($data['from_request']) ? OrderRequest::findOrFail($data['from_request']) : null;
            $order = $this->orders->create($data, $request->user(), $from);
        } catch (ValidationException $e) {
            Cache::forget($token); // gagal, jadi boleh dikirim ulang setelah diperbaiki
            throw $e;
        }

        return redirect()->route('orders.show', $order->id)->with('status', "Pesanan {$order->order_no} dibuat.");
    }

    public function show(Request $request, int $order): View
    {
        $user = $request->user();
        $order = $this->findVisible($request, $order);
        $isAdmin = $user->hasRole('admin');
        $canSeePrice = $user->hasRole('admin', 'bendahara');
        $paid = $canSeePrice ? $this->payments->paidAmount($order->id) : 0;

        return view('orders.show', [
            'payments'     => $canSeePrice ? DB::table('payments as p')->leftJoin('users as u', 'u.id', '=', 'p.verified_by')
                ->where('p.order_id', $order->id)->orderBy('p.id')->get(['p.*', 'u.name as verifier_name']) : collect(),
            'paid'         => $paid,
            'remaining'    => max(0, (int) $order->total_price - $paid),
            'files'        => DB::table('order_files as f')->leftJoin('users as u', 'u.id', '=', 'f.uploaded_by')
                ->where('f.order_id', $order->id)->orderByDesc('f.id')->get(['f.*', 'u.name as uploader_name']),
            'revisions'    => DB::table('order_revisions')->where('order_id', $order->id)->orderBy('number')->get(),
            'fileTypes'    => $this->uploadTypes($user, $order),
            'methods'      => PaymentService::METHODS,
            'order'        => $order->load('customer'),
            'items'        => $this->orders->itemsOf($order->id),
            'designerName' => $this->orders->designers(false)->pluck('user_name', 'id')[$order->designer_id] ?? null,
            'next'         => $this->orders->allowedNext($order, $user),
            'canSeePrice'  => $canSeePrice,
            'isAdmin'      => $isAdmin,
            'canEdit'      => $isAdmin && ! $this->orders->isTerminal($order->status),
            'history'      => $isAdmin ? DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->where('a.entity_type', 'Order')->where('a.entity_id', $order->id)
                ->orderByDesc('a.id')->limit(20)->get(['a.action', 'a.created_at', 'u.name as user_name']) : collect(),
        ]);
    }

    public function edit(Request $request, int $order): View
    {
        $this->adminOnly($request);
        $order = Order::findOrFail($order);
        abort_if($this->orders->isTerminal($order->status), 403, 'Pesanan yang sudah selesai atau dibatalkan tidak bisa diubah.');

        return $this->form($order, null);
    }

    public function update(Request $request, int $order): RedirectResponse
    {
        $this->adminOnly($request);
        $order = Order::findOrFail($order);
        $data = $this->validated($request, false, $this->orders->itemsEditable($order));
        $this->orders->update($order, $data, $request->user());

        return redirect()->route('orders.show', $order->id)->with('status', 'Pesanan diperbarui.');
    }

    public function transition(Request $request, int $order): RedirectResponse
    {
        $order = $this->findVisible($request, $order);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(OrderService::STATUSES))],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ]);
        $order = $this->orders->transition($order, $data['status'], $request->user(), $data['reason'] ?? null, $data['notes'] ?? null);

        return redirect()->route('orders.show', $order->id)->with('status', 'Status menjadi: ' . OrderService::STATUSES[$order->status] . '.');
    }

    /** Jenis berkas yang boleh diunggah pengguna ini pada pesanan ini. */
    private function uploadTypes(\App\Models\User $user, Order $order): array
    {
        if ($this->orders->isTerminal($order->status)) {
            return [];
        }
        if ($user->hasRole('admin')) {
            return OrderFileController::TYPES;
        }

        return $user->hasRole('karyawan') && (int) $order->designer_id === (int) $user->employee?->id
            ? ['design' => OrderFileController::TYPES['design']]
            : [];
    }

    private function form(?Order $order, ?OrderRequest $from): View
    {
        $items = [];
        if ($order) {
            $items = $this->orders->itemsOf($order->id)->where('is_addon', 0)
                ->map(fn ($i) => ['service_id' => $i->service_id, 'qty' => $i->qty, 'unit_price' => $i->unit_price, 'description' => $i->description])->values()->all();
        } elseif ($from) {
            $price = DB::table('services')->where('id', $from->service_id)->value('price_min');
            $items = $from->service_id ? [['service_id' => $from->service_id, 'qty' => 1, 'unit_price' => $price, 'description' => null]] : [];
        }

        return view('orders.form', [
            'order'         => $order,
            'from'          => $from,
            'items'         => $items,
            'itemsEditable' => ! $order || $this->orders->itemsEditable($order),
            'customers'     => DB::table('customers')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'phone']),
            'services'      => DB::table('services')->whereNull('deleted_at')->where('is_active', true)->where('is_addon', false)->orderBy('sort_order')->get(['id', 'name', 'price_min', 'price_max']),
            'designers'     => $this->orders->designers(),
            'segments'      => OrderRequest::CUSTOMER_TYPES,
        ]);
    }

    private function validated(Request $request, bool $creating, bool $withItems): array
    {
        $rules = [
            'designer_id' => ['nullable', 'integer', 'exists:employees,id'],
            'deadline'    => $creating ? ['nullable', 'date', 'after_or_equal:today'] : ['nullable', 'date'],
            'brief'       => ['nullable', 'string', 'max:2000'],
            'is_express'  => ['nullable', 'boolean'],
        ];

        if ($withItems) {
            // Baris layanan yang dikosongkan diabaikan.
            $request->merge(['items' => collect($request->input('items', []))
                ->filter(fn ($i) => is_array($i) && filled($i['service_id'] ?? null))->values()->all()]);
            $rules += [
                'items'                    => ['required', 'array', 'min:1', 'max:10'],
                'items.*.service_id'       => ['required', 'integer', Rule::exists('services', 'id')->whereNull('deleted_at')->where('is_addon', false)],
                'items.*.qty'              => ['required', 'integer', 'min:1', 'max:100'],
                'items.*.unit_price'       => ['required', 'integer', 'min:0', 'max:100000000'],
                'items.*.description'      => ['nullable', 'string', 'max:255'],
            ];
        }

        if ($creating) {
            $rules += [
                'customer_id'  => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
                'new_name'     => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
                'new_phone'    => ['nullable', 'regex:' . self::PHONE_REGEX],
                'new_segment'  => ['nullable', Rule::in(array_keys(OrderRequest::CUSTOMER_TYPES))],
                'status'       => ['required', Rule::in(OrderService::INITIAL_STATUSES)],
                '_once'        => ['required', 'string', 'max:64'],
                'from_request' => ['nullable', 'integer', 'exists:order_requests,id'],
            ];
        }

        return $request->validate($rules, [
            'items.required'          => 'Pilih minimal satu layanan.',
            'new_name.required_without' => 'Pilih pelanggan atau isi nama pelanggan baru.',
            'new_phone.regex'         => 'Nomor WhatsApp harus diawali 08, 62, atau +62.',
            'deadline.after_or_equal' => 'Deadline tidak boleh tanggal yang sudah lewat.',
        ]);
    }
}
