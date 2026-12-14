<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Service::orderBy('is_addon')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Service $s) => self::present($s));

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        $service = DB::transaction(function () use ($data, $request) {
            $service = Service::create($data);
            AuditLogger::log('service.created', $service, null, $service->only(Service::AUDIT_FIELDS), $request->user()->id);

            return $service;
        });

        return response()->json(self::present($service), 201);
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($service, $data, $request) {
            $before = $service->only(Service::AUDIT_FIELDS);
            $service->update($data);
            AuditLogger::log('service.updated', $service, $before, $service->only(Service::AUDIT_FIELDS), $request->user()->id);
        });

        return response()->json(self::present($service->fresh()));
    }

    public function destroy(Request $request, Service $service): JsonResponse
    {
        $name = $service->name;
        DB::transaction(function () use ($service, $request) {
            AuditLogger::log('service.deleted', $service, $service->only(Service::AUDIT_FIELDS), null, $request->user()->id);
            $service->delete();
        });

        return response()->json(['message' => "Layanan {$name} dihapus dari daftar."]);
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
        $data['price_max'] ??= $data['price_min'];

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

    public static function present(Service $s): array
    {
        return [
            'id'          => $s->id,
            'name'        => $s->name,
            'price_min'   => (int) $s->price_min,
            'price_max'   => $s->price_max !== null ? (int) $s->price_max : null,
            'description' => $s->description,
            'sort_order'  => (int) $s->sort_order,
            'is_addon'    => (bool) $s->is_addon,
            'is_active'   => (bool) $s->is_active,
        ];
    }
}
