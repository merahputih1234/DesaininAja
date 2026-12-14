<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OrderRequest;
use App\Services\AuditLogger;
use App\Support\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    private const FIELDS = ['name', 'phone', 'segment', 'notes'];

    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('admin', 'bendahara'), 403);
        $search = trim((string) $request->query('q', ''));

        return DB::table('customers as c')
            ->leftJoin('orders as o', fn ($j) => $j->on('o.customer_id', '=', 'c.id')->whereNull('o.deleted_at'))
            ->whereNull('c.deleted_at')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereLike('c.name', "%{$search}%")->orWhereLike('c.phone', "%{$search}%")))
            ->groupBy('c.id', 'c.name', 'c.phone', 'c.segment', 'c.notes')
            ->orderBy('c.name')
            ->selectRaw('c.id, c.name, c.phone, c.segment, c.notes, COUNT(o.id) as orders_count, MAX(o.ordered_at) as last_order')
            ->paginate(25)
            ->through(fn ($c) => [
                'id' => (int) $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'segment' => $c->segment,
                'notes' => $c->notes,
                'orders_count' => (int) $c->orders_count,
                'last_order' => $c->last_order,
            ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $this->validated($request, null);
        $data['source'] = 'manual';

        $id = DB::table('customers')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
        $customer = Customer::findOrFail($id);
        AuditLogger::log('customer.created', $customer, null, $data, $request->user()->id);

        return response()->json($this->present($customer, 0, null), 201);
    }

    public function update(Request $request, int $customer): JsonResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $row = DB::table('customers')->whereNull('deleted_at')->where('id', $customer)->first();
        abort_unless($row, 404);

        $data = $this->validated($request, (int) $row->id);

        DB::transaction(function () use ($row, $data, $request) {
            DB::table('customers')->where('id', $row->id)->update($data + ['updated_at' => now()]);
            AuditLogger::log('customer.updated', Customer::find($row->id), collect((array) $row)->only(self::FIELDS)->all(), $data, $request->user()->id);
        });

        $updated = Customer::findOrFail($row->id);
        $stats = DB::table('orders')
            ->where('customer_id', $row->id)
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(*) as orders_count, MAX(ordered_at) as last_order')
            ->first();

        return response()->json($this->present($updated, (int) ($stats->orders_count ?? 0), $stats->last_order ?? null));
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        if (filled($request->input('phone'))) {
            $request->merge(['phone' => Site::normalizePhone((string) $request->input('phone'))]);
        }

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'regex:/^628[0-9]{7,12}$/'],
            'segment' => ['required', Rule::in(array_keys(OrderRequest::CUSTOMER_TYPES))],
            'notes'   => ['nullable', 'string', 'max:1000'],
        ], ['phone.regex' => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.']);

        if (! empty($data['phone']) && DB::table('customers')->where('phone', $data['phone'])->whereNull('deleted_at')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor ini sudah dipakai pelanggan lain.']);
        }

        return $data;
    }

    private function present(Customer $c, int $ordersCount, ?string $lastOrder): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'segment' => $c->segment,
            'notes' => $c->notes,
            'orders_count' => $ordersCount,
            'last_order' => $lastOrder,
        ];
    }
}
