<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\Service;
use App\Models\User;
use App\Services\QrisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            ['get', '/api/v1/admin/accounts'],
            ['get', '/api/v1/admin/qris'],
            ['get', '/api/v1/admin/orders/lookups'],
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
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/accounts')->assertForbidden();
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/admin/qris')->assertForbidden();

        // Bendahara boleh baca pelanggan, tapi tidak boleh ubah pelanggan atau akses admin CMS
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/customers')->assertOk();
        $this->api('ifan@desaininaja.com')->postJson('/api/v1/customers', [
            'name' => 'Test',
            'segment' => 'umum',
        ])->assertForbidden();
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/admin/requests')->assertForbidden();
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/admin/services')->assertForbidden();
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/admin/accounts')->assertForbidden();
        $this->api('ifan@desaininaja.com')->putJson('/api/v1/admin/qris', [])->assertForbidden();
        $this->api('fadila@desaininaja.com')->postJson('/api/v1/admin/orders', [])->assertForbidden();
    }

    public function test_admin_can_create_update_delete_and_clear_order_history_via_api(): void
    {
        $serviceId = Service::where('name', 'Poster / Feeds Promosi UMKM')->value('id');
        $designerId = $this->user('fadila@desaininaja.com')->employee->id;
        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/admin/orders/lookups')
            ->assertOk()
            ->assertJsonFragment(['id' => $serviceId]);

        $body = [
            '_once' => (string) Str::uuid(),
            'customer_id' => null,
            'new_name' => 'Pelanggan API',
            'new_phone' => '081234567801',
            'new_segment' => 'umkm',
            'designer_id' => $designerId,
            'status' => 'menunggu_konfirmasi',
            'deadline' => now()->addDays(3)->toDateString(),
            'brief' => 'Poster dibuat dari aplikasi native.',
            'items' => [[
                'service_id' => $serviceId,
                'qty' => 2,
                'unit_price' => 40000,
                'description' => 'Feeds',
            ]],
        ];

        $created = $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/orders', $body)
            ->assertCreated()
            ->assertJsonPath('total_price', 80000)
            ->assertJsonPath('customer', 'Pelanggan API')
            ->json();

        $this->api('fakhriza@desaininaja.com')
            ->getJson("/api/v1/admin/orders/{$created['id']}/edit-data")
            ->assertOk()
            ->assertJsonPath('order.customer_name', 'Pelanggan API')
            ->assertJsonPath('items.0.service_id', $serviceId)
            ->assertJsonPath('items_editable', true);

        $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/orders', $body)
            ->assertStatus(409);

        $this->api('fakhriza@desaininaja.com')
            ->putJson("/api/v1/admin/orders/{$created['id']}", [
                'brief' => 'Brief diperbarui dari Android.',
                'items' => $body['items'],
                'is_express' => false,
            ])
            ->assertOk()
            ->assertJsonPath('brief', 'Brief diperbarui dari Android.');

        $this->api('fakhriza@desaininaja.com')
            ->deleteJson("/api/v1/admin/orders/{$created['id']}")
            ->assertOk();
        $this->assertSoftDeleted('orders', ['id' => $created['id']]);

        $body['_once'] = (string) Str::uuid();
        $body['status'] = 'calon_pesanan';
        $body['new_phone'] = '081234567802';
        $historical = $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/orders', $body)
            ->assertCreated()
            ->json();
        $this->api('fakhriza@desaininaja.com')
            ->postJson("/api/v1/orders/{$historical['id']}/status", [
                'status' => 'dibatalkan',
                'reason' => 'Dibatalkan untuk uji riwayat.',
            ])
            ->assertOk();

        $historyCount = Order::query()
            ->where(fn ($query) => $query->whereIn('status', ['selesai', 'dibatalkan'])->orWhere('is_historical', true))
            ->count();
        $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/orders/clear-history')
            ->assertOk()
            ->assertJsonPath('deleted', $historyCount);
        $this->assertSoftDeleted('orders', ['id' => $historical['id']]);
    }

    public function test_only_admin_can_delete_order_files_from_mobile_api(): void
    {
        Storage::fake('local');
        $order = $this->createOrder();
        $upload = $this->api('fakhriza@desaininaja.com')
            ->post('/api/v1/orders/'.$order->id.'/files', [
                'type' => 'brief',
                'file' => UploadedFile::fake()->image('brief.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->json();
        $file = DB::table('order_files')->where('id', $upload['file']['id'])->first();
        Storage::disk('local')->assertExists($file->path);

        $this->api('ifan@desaininaja.com')
            ->deleteJson("/api/v1/orders/{$order->id}/files/{$file->id}")
            ->assertForbidden();
        $this->api('fakhriza@desaininaja.com')
            ->deleteJson("/api/v1/orders/{$order->id}/files/{$file->id}")
            ->assertOk();

        Storage::disk('local')->assertMissing($file->path);
        $this->assertDatabaseMissing('order_files', ['id' => $file->id]);
    }

    public function test_admin_can_manage_staff_accounts_without_promoting_to_admin(): void
    {
        $created = $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/accounts', [
                'name' => 'Nadia Putri',
                'email' => ' NADIA@DESAININAJA.COM ',
                'role' => 'karyawan',
                'position' => 'Ilustrator',
                'phone' => '081234567899',
                'is_active' => true,
                'password' => 'NadiaRahasia2026',
                'password_confirmation' => 'NadiaRahasia2026',
            ])
            ->assertCreated()
            ->assertJsonPath('email', 'nadia@desaininaja.com')
            ->assertJsonPath('phone', '6281234567899')
            ->json();

        $user = User::with('employee')->findOrFail($created['id']);
        $this->assertTrue(Hash::check('NadiaRahasia2026', $user->password));
        $this->assertSame('Ilustrator', $user->employee?->position);
        $user->createToken('android');

        $this->api('fakhriza@desaininaja.com')
            ->putJson("/api/v1/admin/accounts/{$user->id}", [
                'name' => 'Nadia Putri Baru',
                'email' => 'nadia@desaininaja.com',
                'role' => 'bendahara',
                'position' => 'Desainer',
                'phone' => '',
                'is_active' => false,
                'password' => 'PasswordBaru2026',
                'password_confirmation' => 'PasswordBaru2026',
            ])
            ->assertOk()
            ->assertJsonPath('role', 'bendahara')
            ->assertJsonPath('is_active', false);

        $this->assertFalse($user->fresh()->is_active);
        $this->assertTrue(Hash::check('PasswordBaru2026', $user->fresh()->password));
        $this->assertCount(0, $user->tokens()->get());

        $this->api('fakhriza@desaininaja.com')
            ->putJson("/api/v1/admin/accounts/{$user->id}", [
                'name' => 'Nadia Putri',
                'email' => 'nadia@desaininaja.com',
                'role' => 'admin',
                'position' => 'Owner',
                'is_active' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_admin_can_update_qris_settings_and_preview_dynamic_payload(): void
    {
        Cache::flush();
        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/admin/qris')
            ->assertOk()
            ->assertJsonPath('qris_enabled', true)
            ->assertJsonPath('merchant_name', 'GENTO PROJECT, Otomotif');

        $this->api('fakhriza@desaininaja.com')
            ->putJson('/api/v1/admin/qris', [
                'qris_enabled' => true,
                'qris_static_string' => QrisService::DEFAULT_STATIC_QRIS,
                'qris_fee_type' => 'fixed',
                'qris_fee_value' => 1000,
                'qris_dp_percent' => 40,
                'qris_instructions' => 'Scan QRIS lalu upload bukti.',
            ])
            ->assertOk()
            ->assertJsonPath('qris_fee_type', 'fixed')
            ->assertJsonPath('qris_fee_value', 1000);

        $this->api('fakhriza@desaininaja.com')
            ->postJson('/api/v1/admin/qris/preview', [
                'static_string' => QrisService::DEFAULT_STATIC_QRIS,
                'amount' => 50000,
                'fee_type' => 'fixed',
                'fee_value' => 1000,
            ])
            ->assertOk()
            ->assertJsonPath('totals.total_amount', 51000)
            ->assertJsonPath('valid', true);

        $this->api('fakhriza@desaininaja.com')
            ->putJson('/api/v1/admin/qris', [
                'qris_enabled' => true,
                'qris_static_string' => 'invalid',
                'qris_fee_type' => 'none',
                'qris_fee_value' => 0,
                'qris_dp_percent' => 50,
                'qris_instructions' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qris_static_string']);
    }

    public function test_orders_index_supports_status_and_search_query(): void
    {
        $order = $this->createOrder(['status' => 'menunggu_pengerjaan']);
        app('auth')->forgetGuards();

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/orders?status=menunggu_pengerjaan&q='.urlencode($order->order_no))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_no', $order->order_no);

        $this->api('fakhriza@desaininaja.com')
            ->getJson('/api/v1/orders?status=selesai&q='.urlencode($order->order_no))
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
