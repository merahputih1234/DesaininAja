<?php

namespace Tests\Feature;

use App\Models\OrderRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiDraftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeRequest(): OrderRequest
    {
        return OrderRequest::create([
            'request_no'    => 'WEB-2026-00099',
            'name'          => 'Siti UMKM',
            'whatsapp'      => '6281234567890',
            'customer_type' => 'umkm',
            'service_name'  => 'Poster / Feeds Promosi UMKM',
            'is_express'    => false,
            'brief'         => 'Butuh poster promo minuman kekinian ukuran A4.',
            'status'        => 'baru',
        ]);
    }

    public function test_admin_can_generate_ai_draft_without_modifying_order_request(): void
    {
        config(['services.gemini.api_key' => 'test-key', 'services.gemini.model' => 'gemini-2.5-flash']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Halo Kak Siti, terima kasih sudah menghubungi DesaininAja.']]],
                ]],
            ], 200),
        ]);

        $req = $this->makeRequest();
        $admin = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();

        $this->actingAs($admin)
            ->postJson(route('admin.requests.ai-draft', $req), ['kind' => 'reply'])
            ->assertOk()
            ->assertJson([
                'draft' => 'Halo Kak Siti, terima kasih sudah menghubungi DesaininAja.',
            ]);

        $req->refresh();
        $this->assertSame('baru', $req->status);
        $this->assertNull($req->admin_note);
    }

    public function test_missing_api_key_returns_503_with_clear_message(): void
    {
        config(['services.gemini.api_key' => '']);

        $req = $this->makeRequest();
        $admin = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();

        $this->actingAs($admin)
            ->postJson(route('admin.requests.ai-draft', $req), ['kind' => 'summary'])
            ->assertStatus(503)
            ->assertJsonFragment(['message' => 'GEMINI_API_KEY belum diatur di file .env.']);
    }

    public function test_non_admin_cannot_generate_ai_draft(): void
    {
        $req = $this->makeRequest();
        $bendahara = User::where('email', 'ifan@desaininaja.com')->firstOrFail();
        $karyawan = User::where('email', 'fadila@desaininaja.com')->firstOrFail();

        $this->actingAs($bendahara)
            ->postJson(route('admin.requests.ai-draft', $req), ['kind' => 'reply'])
            ->assertForbidden();

        $this->actingAs($karyawan)
            ->postJson(route('admin.requests.ai-draft', $req), ['kind' => 'reply'])
            ->assertForbidden();
    }
}
