<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OrderRequest;
use App\Services\AuditLogger;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    private const FIELDS = ['name', 'phone', 'segment', 'notes'];

    private function guard(Request $request, bool $write): void
    {
        abort_unless($request->user()->hasRole(...($write ? ['admin', 'sekretaris'] : ['admin', 'sekretaris', 'bendahara'])), 403);
    }

    public function index(Request $request): View
    {
        $this->guard($request, false);
        $search = trim((string) $request->query('q', ''));

        $customers = DB::table('customers as c')
            ->leftJoin('orders as o', fn ($j) => $j->on('o.customer_id', '=', 'c.id')->whereNull('o.deleted_at'))
            ->whereNull('c.deleted_at')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereLike('c.name', "%{$search}%")->orWhereLike('c.phone', "%{$search}%")))
            ->groupBy('c.id', 'c.name', 'c.phone', 'c.segment', 'c.source')
            ->orderBy('c.name')
            ->selectRaw('c.id, c.name, c.phone, c.segment, c.source, COUNT(o.id) as orders_count, MAX(o.ordered_at) as last_order')
            ->paginate(25)->withQueryString();

        return view('customers.index', ['customers' => $customers, 'search' => $search, 'canWrite' => $request->user()->hasRole('admin', 'sekretaris'), 'segments' => OrderRequest::CUSTOMER_TYPES]);
    }

    public function create(Request $request): View
    {
        $this->guard($request, true);

        return view('customers.form', ['customer' => null, 'segments' => OrderRequest::CUSTOMER_TYPES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guard($request, true);
        $data = $this->validated($request, null);
        $data['source'] = 'manual';
        $id = DB::table('customers')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
        AuditLogger::log('customer.created', Customer::find($id), null, $data);

        return redirect()->route('customers.index')->with('status', "Pelanggan {$data['name']} ditambahkan.");
    }

    public function edit(Request $request, int $customer): View
    {
        $this->guard($request, true);

        return view('customers.form', ['customer' => DB::table('customers')->whereNull('deleted_at')->where('id', $customer)->firstOrFail(), 'segments' => OrderRequest::CUSTOMER_TYPES]);
    }

    public function update(Request $request, int $customer): RedirectResponse
    {
        $this->guard($request, true);
        $row = DB::table('customers')->whereNull('deleted_at')->where('id', $customer)->firstOrFail();
        $data = $this->validated($request, $row->id);

        DB::transaction(function () use ($row, $data) {
            DB::table('customers')->where('id', $row->id)->update($data + ['updated_at' => now()]);
            AuditLogger::log('customer.updated', Customer::find($row->id), collect((array) $row)->only(self::FIELDS)->all(), $data);
        });

        return redirect()->route('customers.index')->with('status', "Pelanggan {$data['name']} diperbarui.");
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        if (filled($request->input('phone'))) {
            $request->merge(['phone' => Site::normalizePhone((string) $request->input('phone'))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^628[0-9]{7,12}$/'],
            'segment' => ['required', Rule::in(array_keys(OrderRequest::CUSTOMER_TYPES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['phone.regex' => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.']);

        if (! empty($data['phone']) && DB::table('customers')->where('phone', $data['phone'])->whereNull('deleted_at')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor ini sudah dipakai pelanggan lain.']);
        }

        return $data;
    }
}
