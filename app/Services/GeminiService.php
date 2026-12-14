<?php

namespace App\Services;

use App\Models\OrderRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Integrasi Gemini AI untuk membuat DRAFT teks (tidak pernah menyimpan atau mengirim otomatis).
 */
class GeminiService
{
    public function draftForOrderRequest(OrderRequest $req, string $kind): string
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY belum diatur di file .env.');
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $prompt = $this->buildPrompt($req, $kind);

        $response = Http::timeout(20)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'temperature' => 0.4,
                    'maxOutputTokens' => 600,
                ],
            ]);

        if (! $response->successful()) {
            $detail = trim((string) data_get($response->json(), 'error.message', ''));
            $suffix = $detail !== '' ? " {$detail}" : '';
            throw new RuntimeException('Gagal menghubungi Gemini AI (HTTP ' . $response->status() . ').' . $suffix);
        }

        $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));
        if ($text === '') {
            throw new RuntimeException('Gemini AI tidak mengembalikan teks draft.');
        }

        return $text;
    }

    private function buildPrompt(OrderRequest $req, string $kind): string
    {
        $jenis = OrderRequest::CUSTOMER_TYPES[$req->customer_type] ?? $req->customer_type;
        $layanan = $req->service_name ?: 'Belum dipilih';
        $express = $req->is_express ? 'Ya (Express)' : 'Reguler';
        $deadline = $req->deadline?->format('d-m-Y') ?? 'Belum ditentukan';

        $context = implode("\n", [
            "Nomor Permintaan: {$req->request_no}",
            "Nama Pemesan: {$req->name}",
            "Kategori Pemesan: {$jenis}",
            "Layanan: {$layanan}",
            "Kecepatan: {$express}",
            "Deadline: {$deadline}",
            "Brief Klien:\n{$req->brief}",
        ]);

        if ($kind === 'summary') {
            return "Kamu asisten admin studio desain DesaininAja. Buatlah DRAFT ringkasan brief terstruktur dalam bahasa Indonesia yang ringkas untuk catatan internal / desainer (poin: Kebutuhan Utama, Layanan & Deadline, Hal yang Perlu Dikonfirmasi). Jangan mengarang harga.\n\n{$context}";
        }

        return "Kamu admin studio desain DesaininAja. Buatlah DRAFT balasan WhatsApp yang ramah, sopan, dan ringkas dalam bahasa Indonesia untuk menindaklanjuti permintaan berikut. Sebutkan nama pemesan dan layanan yang diminta, ajak diskusi detail/referensi jika perlu, dan JANGAN menyebutkan atau mengarang angka harga final.\n\n{$context}";
    }
}
