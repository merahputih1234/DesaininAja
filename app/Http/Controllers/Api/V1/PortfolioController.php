<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PortfolioController extends Controller
{
    private const FIELDS = ['title', 'category', 'image_path', 'description', 'is_published', 'sort_order'];

    public function index(): JsonResponse
    {
        $items = PortfolioItem::orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (PortfolioItem $item) => self::present($item));

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, true);
        $data['image_path'] = $request->file('image')->store('portfolio', 'public');

        $item = PortfolioItem::create($data);
        AuditLogger::log('portfolio.created', $item, null, $item->only(self::FIELDS), $request->user()->id);

        return response()->json(self::present($item), 201);
    }

    public function update(Request $request, PortfolioItem $portfolioItem): JsonResponse
    {
        $data = $this->validated($request, false);
        $before = $portfolioItem->only(self::FIELDS);
        $oldImage = $portfolioItem->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('portfolio', 'public');
        }
        if (($data['is_published'] ?? false) && empty($data['image_path'] ?? $oldImage)) {
            throw ValidationException::withMessages([
                'image' => 'Unggah gambar dulu sebelum karya ditampilkan di website.',
            ]);
        }

        $portfolioItem->update($data);
        if ($request->hasFile('image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }
        AuditLogger::log('portfolio.updated', $portfolioItem, $before, $portfolioItem->only(self::FIELDS), $request->user()->id);

        return response()->json(self::present($portfolioItem->fresh()));
    }

    public function destroy(Request $request, PortfolioItem $portfolioItem): JsonResponse
    {
        $title = $portfolioItem->title;
        AuditLogger::log('portfolio.deleted', $portfolioItem, $portfolioItem->only(self::FIELDS), null, $request->user()->id);
        if ($portfolioItem->image_path) {
            Storage::disk('public')->delete($portfolioItem->image_path);
        }
        $portfolioItem->delete();

        return response()->json(['message' => "Karya {$title} dihapus."]);
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'title'        => ['required', 'string', 'max:255'],
            'category'     => ['nullable', 'string', 'max:40'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
            'sort_order'   => ['required', 'integer', 'min:0', 'max:65535'],
            'image'        => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'image.max'   => 'Ukuran gambar maksimal 2 MB.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'image.image' => 'File harus berupa gambar.',
        ]);
        unset($data['image']);

        return $data;
    }

    public static function present(PortfolioItem $item): array
    {
        return [
            'id'           => $item->id,
            'title'        => $item->title,
            'category'     => $item->category,
            'description'  => $item->description,
            'image_path'   => $item->image_path,
            'image_url'    => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
            'sort_order'   => (int) $item->sort_order,
            'is_published' => (bool) $item->is_published,
        ];
    }
}
