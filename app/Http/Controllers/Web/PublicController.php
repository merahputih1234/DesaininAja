<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OrderRequest;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicController extends Controller
{
    /** Layanan aktif dari tabel services (dibaca defensif agar cocok dengan skema Tahap 2). */
    private function activeServices(): Collection
{
    return DB::table('services')
        ->whereNull('deleted_at')
        ->where('is_active', true)
        ->where('is_addon', false)
        ->orderBy('sort_order')->orderBy('id')
        ->get()
        ->map(function ($s) {
            $s->price_label = Site::priceRange($s->price_min, $s->price_max);
            $s->blurb = $s->description ?: Site::serviceBlurb($s->name);

            return $s;
        });
}

private function expressFee(): int
{
    $express = DB::table('services')
        ->whereNull('deleted_at')->where('is_active', true)->where('is_addon', true)
        ->orderBy('sort_order')->first();

    return (int) ($express->price_min ?? config('desaininaja.express_fee'));
}

    private function testimonials(): Collection
    {
        return Testimonial::where('is_published', true)->orderBy('id')->get();
    }

    public function home(): View
    {
        return view('public.home', [
            'services'    => $this->activeServices(),
            'expressFee'  => $this->expressFee(),
            'testimonial' => $this->testimonials()->first(),
        ]);
    }

    public function about(): View { return view('public.about'); }

    public function services(): View
    {
        return view('public.services', ['services' => $this->activeServices(), 'expressFee' => $this->expressFee()]);
    }

    public function pricing(): View
    {
        return view('public.pricing', ['services' => $this->activeServices(), 'expressFee' => $this->expressFee()]);
    }

    public function portfolio(): View
    {
        return view('public.portfolio', [
            'items' => PortfolioItem::where('is_published', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function testimonialsPage(): View
    {
        return view('public.testimonials', ['testimonials' => $this->testimonials()]);
    }

    public function howToOrder(): View { return view('public.how-to-order'); }

    public function contact(): View { return view('public.contact'); }

    public function orderForm(Request $request): View
    {
        return view('public.order', [
            'services'   => $this->activeServices(),
            'expressFee' => $this->expressFee(),
            'selected'   => old('service_id', $request->integer('layanan') ?: null),
        ]);
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        // Honeypot: kolom tersembunyi yang hanya diisi bot. Pura-pura berhasil, tidak disimpan.
        if (filled($request->input('website'))) {
            return redirect()->route('public.order.success');
        }

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'whatsapp'       => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email'          => ['nullable', 'email', 'max:150'],
            'customer_type'  => ['required', Rule::in(array_keys(OrderRequest::CUSTOMER_TYPES))],
            'service_id'     => ['nullable', 'integer', Rule::exists('services', 'id')->whereNull('deleted_at')->where('is_active', true)->where('is_addon', false)],
            'is_express'     => ['nullable', 'boolean'],
            'deadline'       => ['nullable', 'date', 'after_or_equal:today'],
            'brief'          => ['required', 'string', 'min:20', 'max:2000'],
            'reference_link' => ['nullable', 'url', 'max:255'],
        ], [
            'whatsapp.regex'          => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.',
            'brief.min'               => 'Ceritakan kebutuhan desain minimal 20 karakter supaya kami bisa memperkirakan harga.',
            'deadline.after_or_equal' => 'Deadline tidak boleh tanggal yang sudah lewat.',
        ]);

        $orderRequest = DB::transaction(function () use ($data, $request) {
            $model = OrderRequest::create([
                ...$data,
                'whatsapp'     => Site::normalizePhone($data['whatsapp']),
                'is_express'   => (bool) ($data['is_express'] ?? false),
                'service_name' => isset($data['service_id']) ? DB::table('services')->where('id', $data['service_id'])->value('name') : null,
                'status'       => 'baru',
                'ip_address'   => $request->ip(),
            ]);
            // Nomor dari id: unik tanpa risiko balapan.
            $model->update(['request_no' => sprintf('WEB-%s-%05d', now()->format('Y'), $model->id)]);

            return $model;
        });

        return redirect()->route('public.order.success')->with('request_no', $orderRequest->request_no);
    }

    public function orderSuccess(): View
    {
        return view('public.order-success', ['requestNo' => session('request_no')]);
    }
}
