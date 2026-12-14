<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Site;
use App\Support\SiteContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteContentController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json($this->currentValues());
    }

    public function update(Request $request): JsonResponse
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

        $data['whatsapp'] = ! empty($data['whatsapp']) ? Site::normalizePhone($data['whatsapp']) : null;
        $data['instagram'] = ! empty($data['instagram']) ? ltrim($data['instagram'], '@') : null;

        $before = array_intersect_key(SiteContent::all(), array_flip(SiteContent::KEYS));
        SiteContent::setMany($data);
        AuditLogger::log('site_contents.updated', null, $before, $data, $request->user()->id);

        return response()->json($this->currentValues());
    }

    private function currentValues(): array
    {
        $values = [];
        foreach (SiteContent::KEYS as $key) {
            $values[$key] = Site::setting($key) ?? '';
        }

        return $values;
    }
}
