<?php

namespace Tests\Feature;

use App\Models\OrderRequest;
use App\Models\PortfolioItem;
use App\Models\User;
use Database\Seeders\PublicContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function validPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Warung Uji', 'whatsapp' => '081234567890', 'customer_type' => 'umkm',
            'service_id' => DB::table('services')->value('id'), 'is_express' => '1',
            'deadline' => now()->addDays(3)->toDateString(),
            'brief' => 'Poster promo menu baru ukuran feeds Instagram, warna hijau putih.',
        ], $override);
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/tentang', '/layanan', '/harga', '/portofolio', '/testimoni', '/cara-pemesanan', '/kontak', '/pesan'] as $uri) {
            $this->get($uri)->assertOk();
        }
        $this->get('/harga')->assertSee('Rp35.000', false);
    }

    public function test_services_and_pricing_pages_have_distinct_content(): void
    {
        $this->get('/layanan')
            ->assertOk()
            ->assertSee('Layanan desain')
            ->assertSee('Lihat daftar harga')
            ->assertDontSee('Rp35.000', false);

        $this->get('/harga')
            ->assertOk()
            ->assertSee('Daftar harga')
            ->assertSee('Rp35.000', false);
    }

    public function test_about_page_lists_active_accounts_including_admins_and_their_photos(): void
    {
        Storage::fake('public');

        $admin = $this->user('fakhriza@desaininaja.com');
        $teamMember = $this->user('della@desaininaja.com');
        $teamMember->forceFill(['avatar_path' => 'avatars/della.png'])->save();
        Storage::disk('public')->put('avatars/della.png', 'test-image');

        $inactive = $this->user('fadila@desaininaja.com');
        $inactive->forceFill(['is_active' => false])->save();

        $response = $this->get('/tentang')
            ->assertOk()
            ->assertSee($admin->name)
            ->assertSee('Owner')
            ->assertSee($teamMember->name)
            ->assertDontSee($inactive->name);

        $response->assertSee(Storage::disk('public')->url('avatars/della.png'), false);
    }

    public function test_order_form_creates_request_with_number_and_normalized_phone(): void
    {
        config(['desaininaja.whatsapp' => '62895428817107']);

        $this->post('/pesan', $this->validPayload())->assertRedirect('/pesan/terkirim');

        $req = OrderRequest::sole();
        $this->assertSame('baru', $req->status);
        $this->assertSame('6281234567890', $req->whatsapp);
        $this->assertTrue($req->is_express);
        $this->assertMatchesRegularExpression('/^WEB-\d{4}-\d{5}$/', $req->request_no);
        $this->assertNotNull($req->service_name);

        $this->get('/pesan/terkirim')
            ->assertOk()
            ->assertSee('https://wa.me/62895428817107?text=', false)
            ->assertSee($req->request_no)
            ->assertSee('Warung Uji')
            ->assertSee($req->service_name)
            ->assertSee('Ya (Express)')
            ->assertSee('Poster promo menu baru ukuran feeds Instagram')
            ->assertSee('window.location.assign(waUrl)', false);
    }

    public function test_honeypot_submission_is_not_stored(): void
    {
        $this->post('/pesan', $this->validPayload(['website' => 'spam.example']))->assertRedirect('/pesan/terkirim');
        $this->assertSame(0, OrderRequest::count());
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->post('/pesan', $this->validPayload(['whatsapp' => '12345', 'brief' => 'pendek', 'deadline' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors(['whatsapp', 'brief', 'deadline']);
        $this->assertSame(0, OrderRequest::count());
    }

    public function test_only_admin_can_see_and_update_requests(): void
    {
        $this->post('/pesan', $this->validPayload());
        $req = OrderRequest::sole();

        $this->get('/admin/permintaan')->assertRedirect(); // tamu diarahkan ke login
        $this->actingAs($this->user('ifan@desaininaja.com'))->get('/admin/permintaan')->assertForbidden();
        $this->actingAs($this->user('fadila@desaininaja.com'))->get('/admin/permintaan/'.$req->id)->assertForbidden();

        $admin = $this->user('fakhriza@desaininaja.com');
        $this->actingAs($admin)->get('/admin/permintaan')->assertOk()->assertSee($req->request_no);
        $this->actingAs($admin)->patch('/admin/permintaan/'.$req->id, ['status' => 'dihubungi', 'admin_note' => 'Sudah chat'])->assertRedirect();
        $this->assertSame('dihubungi', $req->fresh()->status);
        $this->assertSame($admin->id, $req->fresh()->handled_by);

        // Status 'dijadikan_pesanan' tidak boleh diset manual dari sini
        $this->actingAs($admin)->patch('/admin/permintaan/'.$req->id, ['status' => 'dijadikan_pesanan'])->assertSessionHasErrors('status');
    }

    public function test_rejected_website_request_can_be_deleted_but_unrejected_request_cannot(): void
    {
        $this->post('/pesan', $this->validPayload());
        $req = OrderRequest::sole();
        $admin = $this->user('fakhriza@desaininaja.com');

        $this->delete('/admin/permintaan/'.$req->id)->assertRedirect();
        $this->actingAs($this->user('ifan@desaininaja.com'))
            ->delete('/admin/permintaan/'.$req->id)
            ->assertForbidden();
        $this->assertModelExists($req);

        $this->actingAs($admin)
            ->delete('/admin/permintaan/'.$req->id)
            ->assertStatus(422);
        $this->assertModelExists($req);

        $this->actingAs($admin)
            ->patch('/admin/permintaan/'.$req->id, [
                'status' => 'ditolak',
                'admin_note' => 'Tidak sesuai kebutuhan',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get('/admin/permintaan/'.$req->id)
            ->assertOk()
            ->assertSee('Hapus permintaan');

        $this->actingAs($admin)
            ->delete('/admin/permintaan/'.$req->id)
            ->assertRedirect(route('admin.requests.index'))
            ->assertSessionHas('status', 'Permintaan '.$req->request_no.' yang ditolak berhasil dihapus.');

        $this->assertModelMissing($req);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order_request.deleted',
            'entity_type' => 'OrderRequest',
            'entity_id' => $req->id,
        ]);
    }

    public function test_seeded_content_respects_publish_flag_and_is_idempotent(): void
    {
        $this->get('/testimoni')->assertOk()->assertSee('Bos Rizky, Kedai Muda-Mudi');

        // Portofolio dari laporan belum dipublikasikan, jadi tidak boleh tampil
        $this->assertSame(5, PortfolioItem::where('is_published', false)->count());
        $this->get('/portofolio')->assertOk()->assertDontSee('Banner Toko Imam')->assertSee('Portofolio sedang disiapkan');

        // Seeder ulang tidak menggandakan data dan tidak menimpa keputusan admin
        PortfolioItem::where('title', 'Banner Toko Imam')->update(['is_published' => true]);
        $this->seed(PublicContentSeeder::class);
        $this->assertSame(5, PortfolioItem::count());
        $this->assertTrue(PortfolioItem::where('title', 'Banner Toko Imam')->value('is_published'));
        $this->get('/portofolio')->assertSee('Banner Toko Imam');
    }
}
