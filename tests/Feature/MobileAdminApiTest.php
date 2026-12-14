<?php

namespace Tests\Feature;

use App\Models\OrderRequest;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class MobileAdminApiTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function api(string $email): static
    {
        Sanctum::actingAs($this->user($email), ['*']);

        return $this;
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $endpoints = [
            ['get', '/api/v1/customers'],
            ['post', '/api/v1/customers'],
            ['get', '/api/v1/admin/requests'],
            ['get', '/api/v1/admin/services'],
            ['get', '/api/v1/admin/portfolio'],
            ['get', '/api/v1/admin/testimonials'],
            ['get', '/api/v1/admin/content'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_role_permissions_for_customers_and_admin_cms_modules(): void
    {
        // Karyawan ditolak semua modul pelanggan & admin CMS
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/customers')->assertForbidden();
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/requests')->assertForbidden();
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/services')->assertForbidden();
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/portfolio')->assertForbidden();
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/testimonials')->assertForbidden();
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/content')->assertForbidden();

        // Bendahara boleh baca pelanggan, tapi tidak boleh ubah pelanggan atau akses admin CMS
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/customers')->assertOk();
        $this->api('ifan@desaininaja.com')->postJson('/api/v1/customers', [
            'name' => 'Test',
            'segment' => 'umum',
        ])->assertForbidden();
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/admin/requests')->assertForbidden();
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/admin/services')->assertForbidden();
    }

    public function test_orders_index_supports_status_and_search_query(): void
    {
        $order = $this->createOrder(['status' => 'menunggu_pengerjaan']);
        app('auth')->forgetGuards();

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/orders?status=menunggu_pengerjaan&q=' . urlencode($order->order_no))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_no', $order->order_no);

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/orders?status=selesai&q=' . urlencode($order->order_no))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_can_list_create_search_and_update_customers(): void
    {
        $created = $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/customers', [
                'name' => 'Toko Kopi Nusantara',
                'phone' => '081234567899',
                'segment' => 'umkm',
                'notes' => 'Klien tetap',
            ])
            ->assertCreated()
            ->assertJsonPath('phone', '6281234567899')
            ->assertJsonPath('segment', 'umkm')
            ->json();

        // Nomor telepon duplikat ditolak
        $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/customers', [
                'name' => 'Duplikat',
                'phone' => '+6281234567899',
                'segment' => 'umkm',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);

        // Pencarian dan pembaruan pelanggan
        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/customers?q=nUSaNTara')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->api('fakhriza@desaininaja.com')
            ->putJson("/api/v1/customers/{$created['id']}", [
                'name' => 'Toko Kopi Nusantara Baru',
                'phone' => '081234567899',
                'segment' => 'organisasi',
                'notes' => 'Diubah dari Android',
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Toko Kopi Nusantara Baru')
            ->assertJsonPath('segment', 'organisasi');
    }

    public function test_admin_can_manage_order_requests_and_generate_ai_draft(): void
    {
        $req = OrderRequest::create([
            'request_no' => 'WEB-2026-00777',
            'name' => 'Rina Bakery',
            'whatsapp' => '6281234500001',
            'customer_type' => 'umkm',
            'service_name' => 'Poster / Feeds Promosi UMKM',
            'is_express' => true,
            'brief' => 'Poster promo roti cokelat ukuran IG Story.',
            'status' => 'baru',
        ]);

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/admin/requests?status=baru')
            ->assertOk()
            ->assertJsonPath('data.0.request_no', 'WEB-2026-00777');

        $this->api('fakhriza@desaininaja.com')
            ->getJson("/api/v1/admin/requests/{$req->id}")
            ->assertOk()
            ->assertJsonPath('name', 'Rina Bakery');

        config(['services.gemini.api_key' => 'test-key', 'services.gemini.model' => 'gemini-2.5-flash']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Halo Kak Rina, siap bantu poster promo roti cokelatnya!']]],
                ]],
            ], 200),
        ]);

        $this->api('fakhriza@desaininaja.com')
            ->postJson("/api/v1/admin/requests/{$req->id}/ai-draft", ['kind' => 'reply'])
            ->assertOk()
            ->assertJsonPath('draft', 'Halo Kak Rina, siap bantu poster promo roti cokelatnya!');

        $this->api('fakhriza@desaininaja.com')
            ->patchJson("/api/v1/admin/requests/{$req->id}", [
                'status' => 'dihubungi',
                'admin_note' => 'Sudah dichat via WA',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'dihubungi')
            ->assertJsonPath('admin_note', 'Sudah dichat via WA');
    }

    public function test_admin_can_crud_services_via_api(): void
    {
        $created = $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/services', [
                'name' => 'Desain Kemasan Produk',
                'price_min' => 75000,
                'price_max' => 150000,
                'description' => 'Desain pouch dan box',
                'sort_order' => 10,
                'is_addon' => false,
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Desain Kemasan Produk')
            ->json();

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/admin/services')
            ->assertOk()
            ->assertJsonFragment(['id' => $created['id'], 'name' => 'Desain Kemasan Produk']);

        $this->api('fakhriza@desaininaja.com')
            ->putJson("/api/v1/admin/services/{$created['id']}", [
                'name' => 'Desain Kemasan Premium',
                'price_min' => 100000,
                'price_max' => null,
                'description' => 'Revisi 3x',
                'sort_order' => 5,
                'is_addon' => false,
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Desain Kemasan Premium')
            ->assertJsonPath('price_max', 100000);

        $this->api('fakhriza@desaininaja.com')
            ->deleteJson("/api/v1/admin/services/{$created['id']}")
            ->assertOk();

        $this->assertSoftDeleted('services', ['id' => $created['id']]);
    }

    public function test_admin_can_crud_portfolio_including_multipart_method_override(): void
    {
        Storage::fake('public');

        $image1 = UploadedFile::fake()->image('karya1.jpg', 600, 600);
        $created = $this->api('fakhriza@desaininaja.com')
            ->post('/api/v1/admin/portfolio', [
                'title' => 'Poster Kopi Susu',
                'category' => 'Poster',
                'description' => 'Untuk promosi IG',
                'sort_order' => 1,
                'is_published' => '1',
                'image' => $image1,
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('title', 'Poster Kopi Susu')
            ->assertJsonPath('is_published', true)
            ->json();

        Storage::disk('public')->assertExists($created['image_path']);

        // Update dengan multipart POST + _method=PUT (seperti Retrofit Android)
        $image2 = UploadedFile::fake()->image('karya2.png', 600, 600);
        $updated = $this->api('fakhriza@desaininaja.com')
            ->post("/api/v1/admin/portfolio/{$created['id']}", [
                '_method' => 'PUT',
                'title' => 'Poster Kopi Susu v2',
                'category' => 'Banner',
                'description' => 'Versi revisi',
                'sort_order' => 2,
                'is_published' => '0',
                'image' => $image2,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('title', 'Poster Kopi Susu v2')
            ->assertJsonPath('is_published', false)
            ->json();

        Storage::disk('public')->assertMissing($created['image_path']);
        Storage::disk('public')->assertExists($updated['image_path']);

        $this->api('fakhriza@desaininaja.com')
            ->deleteJson("/api/v1/admin/portfolio/{$created['id']}")
            ->assertOk();

        $this->assertDatabaseMissing('portfolio_items', ['id' => $created['id']]);
        Storage::disk('public')->assertMissing($updated['image_path']);
    }

    public function test_admin_can_crud_testimonials_and_update_site_content(): void
    {
        $created = $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/testimonials', [
                'client_name' => 'Andi Snack',
                'content' => 'Hasil cepat dan rapi!',
                'is_published' => true,
            ])
            ->assertCreated()
            ->json();

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/admin/testimonials')
            ->assertOk()
            ->assertJsonFragment(['client_name' => 'Andi Snack']);

        $this->api('fakhriza@desaininaja.com')
            ->putJson("/api/v1/admin/testimonials/{$created['id']}", [
                'client_name' => 'Andi Snack ID',
                'content' => 'Sangat memuaskan.',
                'is_published' => false,
            ])
            ->assertOk()
            ->assertJsonPath('is_published', false);

        $this->api('fakhriza@desaininaja.com')
            ->deleteJson("/api/v1/admin/testimonials/{$created['id']}")
            ->assertOk();

        $this->assertDatabaseMissing('testimonials', ['id' => $created['id']]);

        // Site content
        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/admin/content')
            ->assertOk()
            ->assertJsonStructure(['whatsapp', 'instagram', 'email', 'city', 'about_text']);

        $this->api('fakhriza@desaininaja.com')
            ->putJson('/api/v1/admin/content', [
                'whatsapp' => '081234567890',
                'instagram' => '@desainin_.aja',
                'email' => 'halo@desaininaja.id',
                'city' => 'Purwokerto',
                'about_text' => 'Jasa desain grafis cepat.',
            ])
            ->assertOk()
            ->assertJsonPath('whatsapp', '6281234567890')
            ->assertJsonPath('instagram', 'desainin_.aja')
            ->assertJsonPath('city', 'Purwokerto');
    }
}
