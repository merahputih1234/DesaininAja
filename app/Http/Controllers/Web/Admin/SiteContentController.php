<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Site;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiteContentController extends Controller
{
    public function edit(): View
    {
        $values = [];
        foreach (SiteContent::KEYS as $key) {
            $values[$key] = $key === 'about_text'
                ? (SiteContent::has('about_text') ? (SiteContent::get('about_text') ?? '') : (string) SiteContent::default('about_text'))
                : Site::setting($key);
        }

        $texts = [];
        foreach (SiteContent::TEXT_KEYS as $key) {
            $texts[$key] = Site::text($key);
        }

        $lists = [];
        foreach (SiteContent::LIST_KEYS as $key) {
            $lists[$key] = Site::list($key);
        }

        return view('admin.content.edit', [
            'values' => $values,
            'texts'  => $texts,
            'lists'  => $lists,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'whatsapp'   => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'instagram'  => ['nullable', 'regex:/^@?[A-Za-z0-9._]{1,30}$/'],
            'email'      => ['nullable', 'email', 'max:150'],
            'city'       => ['required', 'string', 'max:60'],
            'about_text' => ['nullable', 'string', 'max:2000'],
        ];

        $longTextKeys = [
            'hero_subtitle',
            'home_services_note',
            'home_rating_caption',
            'home_cta_description',
            'footer_tagline',
            'services_subtitle',
            'services_notice_body',
            'pricing_subtitle',
            'pricing_terms_items',
            'how_subtitle',
            'portfolio_subtitle',
            'testimonials_subtitle',
            'contact_subtitle',
            'order_subtitle',
        ];

        foreach (SiteContent::TEXT_KEYS as $key) {
            $rules[$key] = ['nullable', 'string', in_array($key, $longTextKeys, true) ? 'max:1500' : 'max:200'];
        }

        $rules += [
            'home_steps'            => ['nullable', 'array', 'max:8'],
            'home_steps.*.title'    => ['nullable', 'string', 'max:120'],
            'home_steps.*.text'     => ['nullable', 'string', 'max:400'],
            'how_steps'             => ['nullable', 'array', 'max:12'],
            'how_steps.*.title'     => ['nullable', 'string', 'max:120'],
            'how_steps.*.text'      => ['nullable', 'string', 'max:400'],
            'about_team'            => ['nullable', 'array', 'max:12'],
            'about_team.*.name'     => ['nullable', 'string', 'max:100'],
            'about_team.*.initials' => ['nullable', 'string', 'max:6'],
            'about_team.*.role'     => ['nullable', 'string', 'max:255'],
        ];

        $validated = $request->validate($rules, [
            'whatsapp.regex'  => 'Nomor WhatsApp harus diawali 08, 62, atau +62, contoh 081234567890.',
            'instagram.regex' => 'Isi nama akun Instagram saja, contoh desainin_.aja.',
        ]);

        $payload = [
            'whatsapp'   => ! empty($validated['whatsapp']) ? Site::normalizePhone($validated['whatsapp']) : null,
            'instagram'  => ! empty($validated['instagram']) ? ltrim($validated['instagram'], '@') : null,
            'email'      => $validated['email'] ?? null,
            'city'       => $validated['city'],
            'about_text' => $validated['about_text'] ?? null,
        ];

        // Simpan teks halaman hanya untuk field yang dikirim di formulir agar permintaan parsial tetap aman.
        foreach (SiteContent::TEXT_KEYS as $key) {
            if ($request->has($key)) {
                $val = trim((string) ($validated[$key] ?? ''));
                $payload[$key] = $val === '' ? null : $val;
            }
        }

        if ($request->has('home_steps')) {
            $steps = $this->cleanSteps($validated['home_steps'] ?? []);
            $payload['home_steps'] = $steps !== [] ? json_encode($steps, JSON_UNESCAPED_UNICODE) : null;
        }

        if ($request->has('how_steps')) {
            $steps = $this->cleanSteps($validated['how_steps'] ?? []);
            $payload['how_steps'] = $steps !== [] ? json_encode($steps, JSON_UNESCAPED_UNICODE) : null;
        }

        if ($request->has('about_team')) {
            $team = $this->cleanTeam($validated['about_team'] ?? []);
            $payload['about_team'] = $team !== [] ? json_encode($team, JSON_UNESCAPED_UNICODE) : null;
        }

        $allKnown = array_merge(SiteContent::KEYS, SiteContent::TEXT_KEYS, SiteContent::LIST_KEYS);
        $before = array_intersect_key(SiteContent::all(), array_flip($allKnown));

        SiteContent::setMany($payload);
        AuditLogger::log('site_contents.updated', null, $before, $payload, $request->user()->id);

        return back()->with('status', 'Isi website utama dan kontak berhasil disimpan.');
    }

    public function resetTexts(Request $request): RedirectResponse
    {
        $keysToReset = array_merge(SiteContent::TEXT_KEYS, SiteContent::LIST_KEYS, ['about_text']);
        $before = array_intersect_key(SiteContent::all(), array_flip($keysToReset));

        DB::table('site_contents')->whereIn('key', $keysToReset)->delete();
        SiteContent::clearCache();

        AuditLogger::log('site_contents.reset_texts', null, $before, ['reset_keys' => $keysToReset], $request->user()->id);

        return back()->with('status', 'Teks halaman website utama dikembalikan ke teks bawaan (kontak tetap dipertahankan).');
    }

    /** @return array<int, array{title: string, text: string}> */
    private function cleanSteps(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            if ($title === '' && $text === '') {
                continue;
            }
            $clean[] = [
                'title' => $title !== '' ? $title : 'Langkah',
                'text'  => $text,
            ];
        }

        return $clean;
    }

    /** @return array<int, array{name: string, initials: string, role: string}> */
    private function cleanTeam(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $role = trim((string) ($row['role'] ?? ''));
            $initials = trim((string) ($row['initials'] ?? ''));
            if ($name === '' && $role === '') {
                continue;
            }
            if ($initials === '' && $name !== '') {
                $parts = preg_split('/\s+/', $name) ?: [];
                $initials = mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($parts, 0, 2))));
            }
            $clean[] = [
                'name'     => $name !== '' ? $name : 'Anggota Tim',
                'initials' => mb_strtoupper(mb_substr($initials ?: 'DA', 0, 3)),
                'role'     => $role,
            ];
        }

        return $clean;
    }
}
