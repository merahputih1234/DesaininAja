<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\PaymentConfirmation;
use App\Services\QrisService;
use App\Support\QrisSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class QrisPaymentWebTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed();
    }

    public function test_only_admin_can_access_and_update_qris_settings(): void
    {
        $this->get('/admin/qris')->assertRedirect();
        $this->as('ifan@desaininaja.com')->get('/admin/qris')->assertForbidden();
        $this->as('fadila@desaininaja.com')->get('/admin/qris')->assertForbidden();

        $this->admin()->get('/admin/qris')
            ->assertOk()
            ->assertSee('GENTO PROJECT, Otomotif')
            ->assertSee('BANYUMAS');

        // String QRIS tidak valid ditolak
        $this->admin()->put('/admin/qris', [
            'qris_enabled'       => '1',
            'qris_static_string' => '000201INVALIDQRIS',
            'qris_fee_type'      => 'none',
            'qris_fee_value'     => '0',
            'qris_dp_percent'    => '50',
        ])->assertSessionHasErrors('qris_static_string');

        // Simpan pengaturan valid dengan biaya tetap
        $this->admin()->put('/admin/qris', [
            'qris_enabled'       => '1',
            'qris_static_string' => QrisService::DEFAULT_STATIC_QRIS,
            'qris_fee_type'      => 'fixed',
            'qris_fee_value'     => '1000',
            'qris_dp_percent'    => '40',
            'qris_instructions'  => 'Scan QRIS lalu upload bukti.',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/qris');

        $this->assertSame('fixed', QrisSettings::get('qris_fee_type'));
        $this->assertSame('1000', QrisSettings::get('qris_fee_value'));
        $this->assertSame('40', QrisSettings::get('qris_dp_percent'));

        // Simulasi endpoint menghasilkan QRIS dinamis valid
        $res = $this->admin()->postJson('/admin/qris/simulasi', [
            'static_string' => QrisService::DEFAULT_STATIC_QRIS,
            'amount'        => 50000,
            'fee_type'      => 'fixed',
            'fee_value'     => 1000,
        ])->assertOk()->json();

        $this->assertTrue($res['valid']);
        $this->assertSame(51000, $res['totals']['total_amount']);
        $this->assertTrue(app(QrisService::class)->validateQRIS($res['dynamic_payload'])['valid']);
    }

    public function test_customer_can_track_request_and_pay_dynamic_qris_dp_after_admin_confirms_price(): void
    {
        Storage::fake('local');

        // 1. Pembeli kirim permintaan dari website
        $serviceId = $this->posterId();
        $this->post('/pesan', [
            'name'          => 'Kopi Senja',
            'whatsapp'      => '081234567899',
            'customer_type' => 'umkm',
            'service_id'    => $serviceId,
            'deadline'      => now()->addDays(4)->toDateString(),
            'brief'         => 'Poster menu kopi susu gula aren ukuran story dan feeds.',
        ])->assertRedirect('/pesan/terkirim');

        $req = OrderRequest::sole();

        // Halaman sukses menampilkan tombol cek status
        $this->get('/pesan/terkirim')->assertOk();

        // Sebelum harga dikonfirmasi admin -> tampilkan status menunggu konfirmasi harga
        $this->get('/cek-pesanan/detail?kode=' . $req->request_no)
            ->assertOk()
            ->assertSee('Menunggu konfirmasi harga dari admin');

        // Lookup dengan nomor WA salah ditolak
        $this->app['session']->flush();
        $this->post('/cek-pesanan', [
            'kode'     => $req->request_no,
            'whatsapp' => '089999999999',
        ])->assertSessionHasErrors('kode');

        // 2. Admin mengonfirmasi harga dengan membuat pesanan resmi (total 100.000, DP 50.000)
        $fadila = $this->user('fadila@desaininaja.com')->employee;
        $this->admin()->post('/pesanan', [
            '_once'        => (string) Str::uuid(),
            'from_request' => $req->id,
            'customer_id'  => '',
            'new_name'     => $req->name,
            'new_phone'    => '081234567899',
            'new_segment'  => 'umkm',
            'designer_id'  => $fadila->id,
            'status'       => 'menunggu_dp',
            'dp_amount'    => 50000,
            'deadline'     => now()->addDays(4)->toDateString(),
            'brief'        => $req->brief,
            'items'        => [['service_id' => $serviceId, 'qty' => 2, 'unit_price' => 50000, 'description' => 'Story & Feeds']],
        ])->assertSessionHasNoErrors();

        $order = Order::where('order_no', 'not like', 'DA-H-%')->latest('id')->firstOrFail();
        $this->assertSame(100000, $order->total_price);
        $this->assertSame(50000, $order->dp_amount);
        $this->assertNotEmpty($order->public_token);

        // 3. Pembeli cek pesanan dengan kode & WA -> diarahkan ke halaman bayar QRIS dinamis
        $this->post('/cek-pesanan', [
            'kode'     => $req->request_no,
            'whatsapp' => '081234567899',
        ])->assertRedirect('/bayar/' . $order->public_token);

        $expectedDynamic = app(QrisService::class)->convertQRIS(QrisService::DEFAULT_STATIC_QRIS, 50000);
        $this->get('/bayar/' . $order->public_token)
            ->assertOk()
            ->assertSee('Rp100.000', false)
            ->assertSee('Rp50.000', false)
            ->assertSee('GENTO PROJECT, Otomotif')
            ->assertSee($expectedDynamic, false);

        // 4. Pembeli upload bukti bayar DP QRIS
        $this->post('/bayar/' . $order->public_token . '/konfirmasi', [
            'payer_name' => 'Kopi Senja (GoPay)',
            'notes'      => 'Sudah bayar jam 10 pagi',
            'proof'      => UploadedFile::fake()->image('bukti-qris.png', 300, 300),
        ])->assertRedirect('/bayar/' . $order->public_token)->assertSessionHasNoErrors();

        $conf = PaymentConfirmation::sole();
        $this->assertSame('pending', $conf->status);
        $this->assertSame(50000, $conf->amount);
        $this->assertSame('qris', $conf->method);
        Storage::disk('local')->assertExists($conf->proof_path);

        // Upload ganda saat masih pending ditolak
        $this->post('/bayar/' . $order->public_token . '/konfirmasi', [
            'payer_name' => 'Kopi Senja',
            'proof'      => UploadedFile::fake()->image('ulang.png', 200, 200),
        ])->assertSessionHasErrors('proof');

        // Desainer (karyawan) tetap TIDAK BOLEH melihat info pembayaran / konfirmasi QRIS
        $this->as('fadila@desaininaja.com')->get('/pesanan/' . $order->id)
            ->assertOk()
            ->assertDontSee('Konfirmasi Bayar QRIS')
            ->assertDontSee('Link Pembayaran Pelanggan')
            ->assertDontSee('Rp50.000');

        // 5. Bendahara / Admin menyetujui bukti bayar -> masuk ke payments & buku kas, status jadi menunggu_pengerjaan
        $beforeCash = $this->summary()['cash'];
        $this->as('ifan@desaininaja.com')->get('/bukti/konfirmasi/' . $conf->id)->assertOk();
        $this->as('fadila@desaininaja.com')->get('/bukti/konfirmasi/' . $conf->id)->assertForbidden();

        $this->as('ifan@desaininaja.com')
            ->post('/konfirmasi-pembayaran/' . $conf->id . '/setujui')
            ->assertRedirect('/pesanan/' . $order->id)
            ->assertSessionHasNoErrors();

        $this->assertSame('approved', $conf->fresh()->status);
        $this->assertSame('menunggu_pengerjaan', $order->fresh()->status);
        $this->assertSame($beforeCash + 50000, $this->summary()['cash']);

        $payment = DB::table('payments')->where('order_id', $order->id)->sole();
        $this->assertSame('dp', $payment->type);
        $this->assertSame('qris', $payment->method);
        $this->assertSame(50000, (int) $payment->amount);
        Storage::disk('local')->assertExists($payment->proof_path);
    }

    public function test_rejected_qris_confirmation_allows_customer_to_resubmit(): void
    {
        Storage::fake('local');
        $order = $this->createOrder(['total_price' => 80000]);
        $order->update(['dp_amount' => 40000]);

        $this->post('/bayar/' . $order->public_token . '/konfirmasi', [
            'payer_name' => 'Pemesan A',
            'proof'      => UploadedFile::fake()->image('buram.jpg', 100, 100),
        ])->assertSessionHasNoErrors();

        $conf = PaymentConfirmation::sole();
        $this->admin()->post('/konfirmasi-pembayaran/' . $conf->id . '/tolak', [
            'rejection_reason' => 'Foto bukti buram dan nominal tidak terbaca.',
        ])->assertRedirect('/pesanan/' . $order->id);

        $this->assertSame('rejected', $conf->fresh()->status);
        $this->assertSame('menunggu_dp', $order->fresh()->status);

        // Pembeli melihat alasan penolakan & bisa kirim ulang bukti baru
        $this->get('/bayar/' . $order->public_token)
            ->assertOk()
            ->assertSee('Foto bukti buram dan nominal tidak terbaca.');

        $this->post('/bayar/' . $order->public_token . '/konfirmasi', [
            'payer_name' => 'Pemesan A',
            'proof'      => UploadedFile::fake()->image('jelas.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, PaymentConfirmation::where('order_id', $order->id)->count());
    }

    public function test_dashboards_and_orders_index_highlight_pending_qris_confirmations_for_admin_and_bendahara_only(): void
    {
        Storage::fake('local');
        $fadila = \App\Models\Employee::whereHas('user', fn ($q) => $q->where('email', 'fadila@desaininaja.com'))->firstOrFail();

        $pendingOrder = $this->createOrder([
            'status'      => 'menunggu_dp',
            'total_price' => 200000,
            'designer_id' => $fadila->id,
        ]);
        $otherOrder = $this->createOrder([
            'status'      => 'menunggu_dp',
            'total_price' => 300000,
        ]);
        session()->forget('status');

        $this->post('/bayar/' . $pendingOrder->public_token . '/konfirmasi', [
            'payer_name' => 'Pemesan QRIS',
            'proof'      => UploadedFile::fake()->image('bukti.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $this->admin()->get('/admin')
            ->assertOk()
            ->assertSee('1 bukti bayar QRIS pending');

        $this->as('ifan@desaininaja.com')->get('/bendahara')
            ->assertOk()
            ->assertSee('1 bukti pembayaran QRIS');

        $this->admin()->get('/pesanan?qris=pending')
            ->assertOk()
            ->assertSee($pendingOrder->order_no)
            ->assertSee('QRIS pending')
            ->assertDontSee($otherOrder->order_no);

        // Karyawan tidak pernah melihat indikator atau filter QRIS
        $this->as('fadila@desaininaja.com')->get('/pesanan?qris=pending')
            ->assertOk()
            ->assertSee($pendingOrder->order_no)
            ->assertDontSee('QRIS pending');
    }

    public function test_mobile_api_exposes_qris_confirmations_and_approval_to_admin_and_bendahara_only(): void
    {
        Storage::fake('local');
        $fadila = \App\Models\Employee::whereHas('user', fn ($q) => $q->where('email', 'fadila@desaininaja.com'))->firstOrFail();

        $order = $this->createOrder([
            'status'      => 'menunggu_dp',
            'total_price' => 250000,
            'designer_id' => $fadila->id,
        ]);

        $this->post('/bayar/' . $order->public_token . '/konfirmasi', [
            'payer_name' => 'Pemesan Mobile',
            'proof'      => UploadedFile::fake()->image('bukti-api.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $conf = PaymentConfirmation::sole();
        $admin = \App\Models\User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();
        $bendahara = \App\Models\User::where('email', 'ifan@desaininaja.com')->firstOrFail();
        $karyawan = \App\Models\User::where('email', 'fadila@desaininaja.com')->firstOrFail();

        $this->actingAs($karyawan, 'sanctum')
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('finance', null);

        $this->actingAs($karyawan, 'sanctum')
            ->getJson("/api/v1/orders/{$order->id}/workflow")
            ->assertOk()
            ->assertJsonPath('payments', null);

        $this->actingAs($karyawan, 'sanctum')
            ->postJson("/api/v1/payment-confirmations/{$conf->id}/approve")
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('finance.pending_qris_confirmations', 1);

        $this->actingAs($bendahara, 'sanctum')
            ->getJson("/api/v1/orders/{$order->id}/workflow")
            ->assertOk()
            ->assertJsonPath('payments.confirmations.0.status', 'pending')
            ->assertJsonPath('payments.confirmations.0.payer_name', 'Pemesan Mobile');

        $this->actingAs($bendahara, 'sanctum')
            ->postJson("/api/v1/payment-confirmations/{$conf->id}/approve")
            ->assertOk();

        $this->assertSame('approved', $conf->fresh()->status);
        $this->assertSame('menunggu_pengerjaan', $order->fresh()->status);
    }
}
