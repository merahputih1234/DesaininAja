<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    private const FIELDS = ['title', 'category', 'image_path', 'description', 'is_published', 'sort_order'];

    public function index(): View
    {
        return view('admin.portfolio.index', ['items' => PortfolioItem::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.portfolio.form', ['item' => new PortfolioItem(['is_published' => false, 'sort_order' => (int) PortfolioItem::max('sort_order') + 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $data['image_path'] = $request->file('image')->store('portfolio', 'public');

        $item = PortfolioItem::create($data);
        AuditLogger::log('portfolio.created', $item, null, $item->only(self::FIELDS));

        return redirect()->route('admin.portfolio.index')->with('status', "Karya {$item->title} ditambahkan.");
    }

    public function edit(PortfolioItem $portfolioItem): View
    {
        return view('admin.portfolio.form', ['item' => $portfolioItem]);
    }

    public function update(Request $request, PortfolioItem $portfolioItem): RedirectResponse
    {
        $data = $this->validated($request, false);
        $before = $portfolioItem->only(self::FIELDS);
        $oldImage = $portfolioItem->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('portfolio', 'public');
        }
        if (($data['is_published'] ?? false) && empty($data['image_path'] ?? $oldImage)) {
            return back()->withInput()->withErrors(['image' => 'Unggah gambar dulu sebelum karya ditampilkan di website.']);
        }

        $portfolioItem->update($data);
        if ($request->hasFile('image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }
        AuditLogger::log('portfolio.updated', $portfolioItem, $before, $portfolioItem->only(self::FIELDS));

        return redirect()->route('admin.portfolio.index')->with('status', "Karya {$portfolioItem->title} diperbarui.");
    }

    public function destroy(PortfolioItem $portfolioItem): RedirectResponse
    {
        AuditLogger::log('portfolio.deleted', $portfolioItem, $portfolioItem->only(self::FIELDS), null);
        if ($portfolioItem->image_path) {
            Storage::disk('public')->delete($portfolioItem->image_path);
        }
        $portfolioItem->delete();

        return redirect()->route('admin.portfolio.index')->with('status', "Karya {$portfolioItem->title} dihapus.");
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'title'        => ['required', 'string', 'max:255'],
            'category'     => ['nullable', 'string', 'max:40'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
            'sort_order'   => ['required', 'integer', 'min:0', 'max:65535'],
            // Tipe dicek dari isi file, bukan nama. Maksimal 2 MB.
            'image'        => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'image.max'   => 'Ukuran gambar maksimal 2 MB.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'image.image' => 'File harus berupa gambar.',
        ]);
        unset($data['image']);

        return $data;
    }
}
