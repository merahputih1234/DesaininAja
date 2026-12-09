<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Site;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteContentController extends Controller
{
    public function edit(): View
    {
        $values = [];
        foreach (SiteContent::KEYS as $key) {
            $values[$key] = Site::setting($key);
        }

        return view('admin.content.edit', ['values' => $values]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp'   => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'instagram'  => ['nullable', 'regex:/^@?[A-Za-z0-9._]{1,30}$/'],
            'email'      => ['nullable', 'email', 'max:150'],
            'city'       => ['required', 'string', 'max:60'],
            'about_text' => ['nullable', 'string', 'max:2000'],
        ], [
            'whatsapp.regex'  => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.',
            'instagram.regex' => 'Isi nama akun Instagram saja, contoh desainin_.aja.',
        ]);

        $data['whatsapp'] = $data['whatsapp'] ? Site::normalizePhone($data['whatsapp']) : null;
        $data['instagram'] = $data['instagram'] ? ltrim($data['instagram'], '@') : null;

        $before = array_intersect_key(SiteContent::all(), array_flip(SiteContent::KEYS));
        SiteContent::setMany($data);
        AuditLogger::log('site_contents.updated', null, $before, $data);

        return back()->with('status', 'Kontak dan teks halaman disimpan.');
    }
}
