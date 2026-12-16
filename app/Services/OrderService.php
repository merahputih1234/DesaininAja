<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\User;
use App\Support\Site;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Satu-satunya pintu untuk membuat dan mengubah pesanan (dipakai web sekarang, API Android di Tahap 6). */
class OrderService
{
    public const STATUSES = [
        'calon_pesanan' => 'Calon pesanan',
        'menunggu_konfirmasi' => 'Menunggu konfirmasi',
        'menunggu_dp' => 'Menunggu DP',
        'menunggu_pengerjaan' => 'Menunggu pengerjaan',
        'sedang_dikerjakan' => 'Sedang dikerjakan',
        'menunggu_qc' => 'Menunggu quality control',
        'menunggu_revisi' => 'Menunggu revisi',
        'menunggu_pelunasan' => 'Menunggu pelunasan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const MAX_REVISIONS = 3;

    public const INITIAL_STATUSES = ['calon_pesanan', 'menunggu_konfirmasi', 'menunggu_dp', 'menunggu_pengerjaan'];

    /** Harga dan layanan hanya boleh diubah sebelum pengerjaan dimulai dan sebelum pembayaran tercatat. */
    private const EDITABLE_STATUSES = ['calon_pesanan', 'menunggu_konfirmasi', 'menunggu_dp'];

    private const FLOW = [
        'calon_pesanan' => ['menunggu_konfirmasi', 'menunggu_dp', 'menunggu_pengerjaan', 'dibatalkan'],
        'menunggu_konfirmasi' => ['menunggu_dp', 'menunggu_pengerjaan', 'dibatalkan'],
        'menunggu_dp' => ['menunggu_pengerjaan', 'dibatalkan'],
        'menunggu_pengerjaan' => ['sedang_dikerjakan', 'dibatalkan'],
        'sedang_dikerjakan' => ['menunggu_qc', 'dibatalkan'],
        'menunggu_qc' => ['sedang_dikerjakan', 'menunggu_revisi', 'menunggu_pelunasan', 'dibatalkan'],
        'menunggu_revisi' => ['sedang_dikerjakan', 'dibatalkan'],
        'menunggu_pelunasan' => ['selesai', 'dibatalkan'],
    ];

    /** Langkah yang boleh dilakukan desainer pada pesanannya sendiri. */
    private const DESIGNER_FLOW = [
        'menunggu_pengerjaan' => ['sedang_dikerjakan'],
        'sedang_dikerjakan' => ['menunggu_qc'],
        'menunggu_revisi' => ['sedang_dikerjakan'],
    ];

    public function __construct(private PaymentService $payments) {}

    private const AUDIT_FIELDS = ['order_no', 'customer_id', 'designer_id', 'status', 'ordered_at', 'deadline_at', 'brief', 'total_price', 'dp_amount', 'is_express', 'revision_count', 'cancel_reason'];

    public function isTerminal(string $status): bool
    {
        return in_array($status, ['selesai', 'dibatalkan'], true);
    }

    public function allowedNext(Order $order, User $by): array
    {
        if ($by->hasRole('admin', 'sekretaris')) {
            $next = self::FLOW[$order->status] ?? [];
        } elseif ($by->hasRole('karyawan') && $order->designer_id && (int) $order->designer_id === (int) $by->employee?->id) {
            $next = self::DESIGNER_FLOW[$order->status] ?? [];
        } else {
            $next = [];
        }
        if ((int) $order->revision_count >= self::MAX_REVISIONS) {
            $next = array_values(array_diff($next, ['menunggu_revisi']));
        }

        return $next;
    }

    public function itemsEditable(Order $order): bool
    {
        return in_array($order->status, self::EDITABLE_STATUSES, true)
            && ! DB::table('payments')->where('order_id', $order->id)->exists();
    }

    public function itemsOf(int $orderId): Collection
    {
        return DB::table('order_items as i')
            ->join('services as s', 's.id', '=', 'i.service_id')
            ->where('i.order_id', $orderId)->orderBy('i.id')
            ->get(['i.*', 's.name as service_name', 's.is_addon']);
    }

    /** employees digabung users untuk nama. @return Collection<int, object> */
    public function designers(bool $onlyActive = true): Collection
    {
        return DB::table('employees')->join('users', 'users.id', '=', 'employees.user_id')
            ->when($onlyActive, fn ($q) => $q->where('users.is_active', true))
            ->orderBy('users.name')
            ->select('employees.*', 'users.name as user_name')->get();
    }

    public function create(array $data, User $by, ?OrderRequest $from = null): Order
    {
        return DB::transaction(function () use ($data, $by, $from) {
            if ($from) {
                $from = OrderRequest::whereKey($from->id)->lockForUpdate()->firstOrFail();
                if ($from->status === 'dijadikan_pesanan') {
                    throw ValidationException::withMessages(['from_request' => 'Permintaan ini sudah dijadikan pesanan.']);
                }
            }

            $express = (bool) ($data['is_express'] ?? false);
            $items = $this->buildItems($data['items'], $express);
            $totalPrice = (int) $items->sum('subtotal');
            $dpAmount = isset($data['dp_amount']) && (int) $data['dp_amount'] > 0
                ? min($totalPrice, (int) $data['dp_amount'])
                : null;

            $order = Order::create([
                'order_no' => 'TMP-'.Str::random(20), // diganti segera dengan nomor dari id (unik tanpa balapan)
                'customer_id' => $this->resolveCustomer($data, $from),
                'designer_id' => $data['designer_id'] ?? null,
                'status' => $data['status'],
                'ordered_at' => now()->toDateString(),
                'deadline_at' => $this->deadline($data['deadline'] ?? null),
                'brief' => $data['brief'] ?? null,
                'total_price' => $totalPrice,
                'dp_amount' => $dpAmount,
                'public_token' => Str::random(32),
                'is_express' => $express,
                'revision_count' => 0,
                'source' => $from ? 'web' : 'manual',
                'is_historical' => false,
                'created_by' => $by->id,
            ]);
            $order->update(['order_no' => sprintf('DA-%s-%04d', now()->format('Y'), $order->id)]);
            $this->insertItems($order->id, $items);

            if ($from) {
                $from->update(['status' => 'dijadikan_pesanan', 'order_id' => $order->id, 'handled_by' => $by->id, 'handled_at' => now()]);
            }
            AuditLogger::log('order.created', $order, null, $order->only(self::AUDIT_FIELDS) + ['items' => $items->all(), 'from_request' => $from?->request_no], $by->id);
            AdminNotificationService::orderCreated($order->loadMissing('customer'), $by);

            return $order;
        });
    }

    public function update(Order $order, array $data, User $by): Order
    {
        return DB::transaction(function () use ($order, $data, $by) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($this->isTerminal($order->status)) {
                throw ValidationException::withMessages(['status' => 'Pesanan yang sudah selesai atau dibatalkan tidak bisa diubah.']);
            }

            $before = $order->only(self::AUDIT_FIELDS);
            $attrs = [
                'designer_id' => $data['designer_id'] ?? null,
                'deadline_at' => $this->deadline($data['deadline'] ?? null),
                'brief' => $data['brief'] ?? null,
            ];
            if (filled($data['customer_id'] ?? null)) {
                $attrs['customer_id'] = (int) $data['customer_id'];
            }
            if (filled($data['ordered_at'] ?? null)) {
                $attrs['ordered_at'] = $data['ordered_at'];
            }
            $items = null;
            $effectiveTotal = (int) $order->total_price;
            if (isset($data['items']) && $this->itemsEditable($order)) {
                $express = (bool) ($data['is_express'] ?? false);
                $items = $this->buildItems($data['items'], $express);
                DB::table('order_items')->where('order_id', $order->id)->delete();
                $this->insertItems($order->id, $items);
                $effectiveTotal = (int) $items->sum('subtotal');
                $attrs['total_price'] = $effectiveTotal;
                $attrs['is_express'] = $express;
            }
            if (array_key_exists('dp_amount', $data) && $this->itemsEditable($order)) {
                $attrs['dp_amount'] = (int) ($data['dp_amount'] ?? 0) > 0
                    ? min($effectiveTotal, (int) $data['dp_amount'])
                    : null;
            }
            if (empty($order->public_token)) {
                $attrs['public_token'] = Str::random(32);
            }
            $order->update($attrs);
            AuditLogger::log('order.updated', $order, $before, $order->only(self::AUDIT_FIELDS) + ($items ? ['items' => $items->all()] : []), $by->id);

            return $order;
        });
    }

    public function transition(Order $order, string $to, User $by, ?string $reason = null, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($order, $to, $by, $reason, $notes) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($to, $this->allowedNext($order, $by), true)) {
                $message = $to === 'menunggu_revisi' && (int) $order->revision_count >= self::MAX_REVISIONS
                    ? 'Batas '.self::MAX_REVISIONS.' revisi mayor sudah tercapai.'
                    : 'Perubahan status ini tidak diizinkan.';
                throw ValidationException::withMessages(['status' => $message]);
            }
            if ($to === 'dibatalkan' && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
            }

            if ($to === 'selesai' && $this->payments->paidAmount($order->id) < (int) $order->total_price) {
                throw ValidationException::withMessages(['status' => 'Pesanan belum lunas. Catat pelunasan dulu sebelum menandai selesai.']);
            }

            $before = $order->only(self::AUDIT_FIELDS);
            $attrs = ['status' => $to];
            if ($to === 'menunggu_revisi') {
                $attrs['revision_count'] = (int) $order->revision_count + 1;
                DB::table('order_revisions')->insert([
                    'order_id' => $order->id, 'number' => $attrs['revision_count'], 'notes' => $notes,
                    'requested_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if ($order->status === 'menunggu_revisi' && $to === 'sedang_dikerjakan') {
                DB::table('order_revisions')->where('order_id', $order->id)->whereNull('resolved_at')->update(['resolved_at' => now(), 'updated_at' => now()]);
            }
            if ($to === 'dibatalkan') {
                $attrs['cancelled_at'] = now();
                $attrs['cancel_reason'] = $reason;
            }
            $order->update($attrs);
            AuditLogger::log('order.status_changed', $order, $before, $order->only(self::AUDIT_FIELDS), $by->id);
            AdminNotificationService::processUpdated($order, $before['status'], $to, $by, $notes ?? $reason);

            return $order;
        });
    }

    /** @return Collection<int, array<string, mixed>> */
    private function buildItems(array $rows, bool $express): Collection
    {
        $items = collect($rows)->map(fn ($r) => [
            'service_id' => (int) $r['service_id'],
            'description' => $r['description'] ?? null,
            'qty' => (int) $r['qty'],
            'unit_price' => (int) $r['unit_price'],
            'is_express' => false,
            'subtotal' => (int) $r['qty'] * (int) $r['unit_price'],
        ]);

        if ($express) {
            $addon = DB::table('services')->whereNull('deleted_at')->where('is_active', true)->where('is_addon', true)->orderBy('sort_order')->first();
            if ($addon) {
                $items->push([
                    'service_id' => (int) $addon->id, 'description' => 'Biaya express', 'qty' => 1,
                    'unit_price' => (int) $addon->price_min, 'is_express' => true, 'subtotal' => (int) $addon->price_min,
                ]);
            }
        }

        return $items->values();
    }

    private function insertItems(int $orderId, Collection $items): void
    {
        DB::table('order_items')->insert(
            $items->map(fn ($i) => $i + ['order_id' => $orderId, 'created_at' => now(), 'updated_at' => now()])->all()
        );
    }

    /** Pelanggan yang dipilih, atau pelanggan dengan nomor sama, atau baru. Nomor yang sama tidak membuat pelanggan ganda. */
    private function resolveCustomer(array $data, ?OrderRequest $from): int
    {
        if (! empty($data['customer_id'])) {
            return (int) $data['customer_id'];
        }
        $phone = ! blank($data['new_phone'] ?? null) ? Site::normalizePhone($data['new_phone']) : null;
        if ($phone && ($existing = DB::table('customers')->where('phone', $phone)->whereNull('deleted_at')->value('id'))) {
            return (int) $existing;
        }

        return (int) DB::table('customers')->insertGetId([
            'name' => $data['new_name'],
            'phone' => $phone,
            'segment' => $data['new_segment'] ?? 'umum',
            'source' => $from ? 'web' : 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function deadline(?string $date): ?Carbon
    {
        return $date ? Carbon::parse($date)->setTime(23, 59) : null;
    }
}
