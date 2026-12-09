<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    private const FIELDS = ['client_name', 'content', 'is_published'];

    public function index(): View
    {
        return view('admin.testimonials.index', ['testimonials' => Testimonial::orderByDesc('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.testimonials.form', ['testimonial' => new Testimonial(['is_published' => false])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $testimonial = Testimonial::create($this->validated($request));
        AuditLogger::log('testimonial.created', $testimonial, null, $testimonial->only(self::FIELDS));

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni ditambahkan.');
    }

    public function edit(Testimonial $testimonial): View
    {
        return view('admin.testimonials.form', ['testimonial' => $testimonial]);
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $before = $testimonial->only(self::FIELDS);
        $testimonial->update($this->validated($request));
        AuditLogger::log('testimonial.updated', $testimonial, $before, $testimonial->only(self::FIELDS));

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni diperbarui.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        AuditLogger::log('testimonial.deleted', $testimonial, $testimonial->only(self::FIELDS), null);
        $testimonial->delete();

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni dihapus.');
    }

    private function validated(Request $request): array
    {
        // Rating tidak dikelola di sini: tidak ditampilkan dan tidak boleh dikarang.
        return $request->validate([
            'client_name'  => ['required', 'string', 'max:255'],
            'content'      => ['required', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
        ]);
    }
}
