<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    private const FIELDS = ['client_name', 'content', 'is_published'];

    public function index(): JsonResponse
    {
        $items = Testimonial::orderByDesc('id')->get()
            ->map(fn (Testimonial $t) => self::present($t));

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $testimonial = Testimonial::create($this->validated($request));
        AuditLogger::log('testimonial.created', $testimonial, null, $testimonial->only(self::FIELDS), $request->user()->id);

        return response()->json(self::present($testimonial), 201);
    }

    public function update(Request $request, Testimonial $testimonial): JsonResponse
    {
        $before = $testimonial->only(self::FIELDS);
        $testimonial->update($this->validated($request));
        AuditLogger::log('testimonial.updated', $testimonial, $before, $testimonial->only(self::FIELDS), $request->user()->id);

        return response()->json(self::present($testimonial->fresh()));
    }

    public function destroy(Request $request, Testimonial $testimonial): JsonResponse
    {
        AuditLogger::log('testimonial.deleted', $testimonial, $testimonial->only(self::FIELDS), null, $request->user()->id);
        $testimonial->delete();

        return response()->json(['message' => 'Testimoni dihapus.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'client_name'  => ['required', 'string', 'max:255'],
            'content'      => ['required', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
        ]);
    }

    public static function present(Testimonial $t): array
    {
        return [
            'id'           => $t->id,
            'client_name'  => $t->client_name,
            'content'      => $t->content,
            'is_published' => (bool) $t->is_published,
        ];
    }
}
