<?php

namespace Tests\Feature;

use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    private function admin(): static
    {
        return $this->as('fakhriza@desaininaja.com');
    }

    private function servicePayload(array $o = []): array
    {
        return array_merge(['name' => 'Layanan Uji', 'price_min' => 30000, 'price_max' => 45000, 'is_addon' => 0, 'is_active' => 1, 'sort_order' => 9, 'description' => ''], $o);
    }

    public function test_only_admin_can_use_cms(): void
{
    $uris = ['/admin/layanan', '/admin/portofolio', '/admin/testimoni', '/admin/konten'];

    // Tamu dulu, sebelum ada pengguna yang login di tes ini
    foreach ($uris as $uri) {
        $this->get($uri)->assertRedirect();
    }

    foreach ($uris as $uri) {
        $this->as('ifan@desaininaja.com')->get($uri)->assertForbidden();   // bendahara
        $this->as('fadila@desaininaja.com')->get($uri)->assertForbidden(); // karyawan
        $this->admin()->get($uri)->assertOk();
    }

    $this->as('fadila@desaininaja.com')
        ->post('/admin/testimoni', ['client_name' => 'x', 'content' => 'y', 'is_published' => 1])
        ->assertForbidden();
    $this->assertSame(1, Testimonial::count()); // tidak ada testimoni baru yang lolos (hanya milik Bos Rizky)
}

    public function test_price_change_shows_on_website_and_is_audited(): void
    {
        $service = Service::where('name', 'Poster / Feeds Promosi UMKM')->firstOrFail();

        $this->admin()->put("/admin/layanan/{$service->id}", $this->servicePayload(['name' => $service->name, 'price_min' => 40000, 'price_max' => 55000, 'sort_order' => 1]))
            ->assertRedirect('/admin/layanan');

        $this->get('/harga')->assertSee('Rp40.000–Rp55.000', false);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.updated', 'entity_type' => 'Service', 'entity_id' => $service->id]);
    }

    public function test_price_max_cannot_be_below_min_and_empty_max_defaults_to_min(): void
    {
        $this->admin()->post('/admin/layanan', $this->servicePayload(['price_min' => 50000, 'price_max' => 10000]))->assertSessionHasErrors('price_max');
        $this->assertDatabaseMissing('services', ['name' => 'Layanan Uji']);

        $this->admin()->post('/admin/layanan', $this->servicePayload(['price_max' => '']))->assertRedirect('/admin/layanan');
        $this->assertDatabaseHas('services', ['name' => 'Layanan Uji', 'price_min' => 30000, 'price_max' => 30000, 'slug' => 'layanan-uji']);
    }

    public function test_deleted_or_inactive_service_is_hidden_and_rows_are_soft_deleted(): void
    {
        $this->admin()->post('/admin/layanan', $this->servicePayload());
        $service = Service::where('name', 'Layanan Uji')->firstOrFail();
        $this->get('/layanan')->assertSee('Layanan Uji');

        $this->admin()->put("/admin/layanan/{$service->id}", $this->servicePayload(['is_active' => 0]));
        $this->get('/layanan')->assertDontSee('Layanan Uji');

        $this->admin()->delete("/admin/layanan/{$service->id}")->assertRedirect('/admin/layanan');
        $this->assertSoftDeleted('services', ['id' => $service->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.deleted', 'entity_id' => $service->id]);

        // Nama sama bisa dibuat lagi tanpa bentrok slug
        $this->admin()->post('/admin/layanan', $this->servicePayload())->assertRedirect('/admin/layanan');
        $this->assertDatabaseHas('services', ['slug' => 'layanan-uji-2']);
    }

    public function test_portfolio_upload_is_validated_and_publish_needs_image(): void
    {
        Storage::fake('public');
        $payload = ['title' => 'Karya Uji', 'category' => 'Poster', 'is_published' => 1, 'sort_order' => 9];

        $this->admin()->post('/admin/portofolio', $payload + ['image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')])->assertSessionHasErrors('image');
        $this->admin()->post('/admin/portofolio', $payload + ['image' => UploadedFile::fake()->image('besar.jpg')->size(3000)])->assertSessionHasErrors('image');
        $this->admin()->post('/admin/portofolio', $payload)->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('portfolio_items', ['title' => 'Karya Uji']);

        $this->admin()->post('/admin/portofolio', $payload + ['image' => UploadedFile::fake()->image('ok.jpg', 600, 800)->size(500)])->assertRedirect('/admin/portofolio');
        $item = PortfolioItem::where('title', 'Karya Uji')->firstOrFail();
        Storage::disk('public')->assertExists($item->image_path);
        $this->get('/portofolio')->assertSee('Karya Uji');

        // Ganti gambar menghapus file lama
        $old = $item->image_path;
        $this->admin()->put("/admin/portofolio/{$item->id}", $payload + ['image' => UploadedFile::fake()->image('baru.png', 600, 800)])->assertRedirect('/admin/portofolio');
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($item->fresh()->image_path);

        // Hapus karya menghapus file dan baris
        $path = $item->fresh()->image_path;
        $this->admin()->delete("/admin/portofolio/{$item->id}");
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);
    }

    public function test_publishing_seeded_item_without_image_is_refused(): void
    {
        $item = PortfolioItem::where('title', 'Banner Toko Imam')->firstOrFail();
        $this->admin()->put("/admin/portofolio/{$item->id}", ['title' => $item->title, 'is_published' => 1, 'sort_order' => 1])->assertSessionHasErrors('image');
        $this->assertFalse($item->fresh()->is_published);
    }

    public function test_testimonial_publish_flag_controls_visibility(): void
    {
        $this->admin()->post('/admin/testimoni', ['client_name' => 'Klien Uji', 'content' => 'Mantap sekali', 'is_published' => 0])->assertRedirect('/admin/testimoni');
        $t = Testimonial::where('client_name', 'Klien Uji')->firstOrFail();
        $this->get('/testimoni')->assertDontSee('Mantap sekali');

        $this->admin()->put("/admin/testimoni/{$t->id}", ['client_name' => 'Klien Uji', 'content' => 'Mantap sekali', 'is_published' => 1]);
        $this->get('/testimoni')->assertSee('Mantap sekali');
        $this->assertDatabaseHas('audit_logs', ['action' => 'testimonial.updated', 'entity_id' => $t->id]);
    }

    public function test_contact_settings_update_public_pages_and_are_audited(): void
    {
        $this->admin()->put('/admin/konten', ['whatsapp' => '081111222333', 'instagram' => '@desainin_.aja', 'email' => 'halo@desaininaja.com', 'city' => 'Purwokerto', 'about_text' => "Kami tim kecil.\nKami suka desain."])
            ->assertSessionHasNoErrors();

        $this->get('/kontak')->assertSee('wa.me/6281111222333', false)->assertSee('halo@desaininaja.com');
        $this->get('/tentang')->assertSee('Kami tim kecil.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'site_contents.updated']);

        // Dikosongkan admin = tombol WhatsApp hilang, tidak kembali ke nilai .env
        $this->admin()->put('/admin/konten', ['whatsapp' => '', 'instagram' => 'desainin_.aja', 'email' => '', 'city' => 'Purwokerto', 'about_text' => ''])->assertSessionHasNoErrors();
        $this->get('/kontak')->assertDontSee('wa.me');
    }

    public function test_invalid_contact_input_is_rejected(): void
    {
        $this->admin()->put('/admin/konten', ['whatsapp' => '123', 'instagram' => 'https://x.com/a b', 'email' => 'bukan-email', 'city' => ''])
            ->assertSessionHasErrors(['whatsapp', 'instagram', 'email', 'city']);
    }

    public function test_only_admin_can_edit_and_reset_main_website_content(): void
    {
        $payload = [
            'whatsapp'              => '081234567890',
            'instagram'             => 'desainin_.aja',
            'email'                 => 'halo@desaininaja.com',
            'city'                  => 'Banyumas',
            'hero_title'            => 'Desain Cepat dan Berkarakter.',
            'hero_subtitle'         => 'Solusi visual untuk brand lokal',
            'hero_cta_text'         => 'Mulai Pesan Sekarang',
            'home_services_title'   => 'Pilih Layanan Terbaik',
            'home_cta_title'        => 'Butuh Desain Hari Ini?',
            'footer_tagline'        => 'Studio desain kreatif dari {city}.',
            'about_title'           => 'Tentang Tim DesaininAja',
            'about_text'            => 'Kami membantu UMKM tampil menonjol.',
            'pricing_terms_items'   => "DP 50% di awal.\nRevisi maksimal 3 kali.",
            'home_steps'            => [
                ['title' => '1. Konsultasi', 'text' => 'Diskusikan kebutuhan Anda.'],
                ['title' => '2. Bayar DP', 'text' => 'Gunakan QRIS dinamis.'],
            ],
            'about_team'            => [
                ['name' => 'Raka Pratama', 'initials' => 'RP', 'role' => 'Lead Designer'],
            ],
            'how_steps'             => [
                ['title' => 'Kirim Brief', 'text' => 'Isi form pemesanan online.'],
            ],
        ];

        // Non-admin ditolak
        $this->as('ifan@desaininaja.com')->put('/admin/konten', $payload)->assertForbidden();
        $this->as('fadila@desaininaja.com')->put('/admin/konten', $payload)->assertForbidden();
        $this->as('ifan@desaininaja.com')->post('/admin/konten/reset')->assertForbidden();
        $this->as('fadila@desaininaja.com')->post('/admin/konten/reset')->assertForbidden();

        // Admin menyimpan perubahan isi web utama
        $this->admin()->put('/admin/konten', $payload)->assertSessionHasNoErrors()->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Desain Cepat dan Berkarakter.')
            ->assertSee('Solusi visual untuk brand lokal')
            ->assertSee('Mulai Pesan Sekarang')
            ->assertSee('Pilih Layanan Terbaik')
            ->assertSee('Butuh Desain Hari Ini?')
            ->assertSee('Studio desain kreatif dari Banyumas.')
            ->assertSee('1. Konsultasi');

        $this->get('/tentang')
            ->assertOk()
            ->assertSee('Tentang Tim DesaininAja')
            ->assertSee('Kami membantu UMKM tampil menonjol.')
            ->assertSee('Raka Pratama')
            ->assertSee('Lead Designer');

        $this->get('/cara-pemesanan')
            ->assertOk()
            ->assertSee('Kirim Brief');

        $this->get('/harga')
            ->assertOk()
            ->assertSee('DP 50% di awal.');

        $this->assertDatabaseHas('audit_logs', ['action' => 'site_contents.updated']);

        // Reset teks ke bawaan tetap mempertahankan kontak & kota
        $this->admin()->post('/admin/konten/reset')->assertSessionHasNoErrors()->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Biar usahamu nggak kelihatan pasaran.')
            ->assertDontSee('Desain Cepat dan Berkarakter.');
        $this->get('/kontak')->assertSee('Banyumas')->assertSee('wa.me/6281234567890', false);
        $this->assertDatabaseHas('audit_logs', ['action' => 'site_contents.reset_texts']);
    }
}
