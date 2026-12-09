<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', ['services' => Service::orderBy('is_addon')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true, 'sort_order' => (int) Service::max('sort_order') + 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        $service = DB::transaction(function () use ($data) {
            $service = Service::create($data);
            AuditLogger::log('service.created', $service, null, $service->only(Service::AUDIT_FIELDS));

            return $service;
        });

        return redirect()->route('admin.services.index')->with('status', "Layanan {$service->name} ditambahkan.");
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', ['service' => $service]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $this->validated($request); // slug tidak diubah agar tautan lama tetap berlaku

        DB::transaction(function () use ($service, $data) {
            $before = $service->only(Service::AUDIT_FIELDS);
            $service->update($data);
            AuditLogger::log('service.updated', $service, $before, $service->only(Service::AUDIT_FIELDS));
        });

        return redirect()->route('admin.services.index')->with('status', "Layanan {$service->name} diperbarui.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        DB::transaction(function () use ($service) {
            AuditLogger::log('service.deleted', $service, $service->only(Service::AUDIT_FIELDS), null);
            $service->delete(); // soft delete: pesanan lama yang memakai layanan ini tetap utuh
        });

        return redirect()->route('admin.services.index')->with('status', "Layanan {$service->name} dihapus dari daftar.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'price_min'   => ['required', 'integer', 'min:0', 'max:100000000'],
            'price_max'   => ['nullable', 'integer', 'gte:price_min', 'max:100000000'],
            'is_addon'    => ['required', 'boolean'],
            'is_active'   => ['required', 'boolean'],
            'sort_order'  => ['required', 'integer', 'min:0', 'max:65535'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'price_max.gte' => 'Harga maksimal tidak boleh lebih kecil dari harga minimal.',
        ]);
        $data['price_max'] ??= $data['price_min']; // kolom price_max wajib diisi

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'layanan';
        $slug = $base;
        for ($i = 2; Service::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
