<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_order_request_payment_and_process_updates_create_admin_notifications(): void
    {
        Storage::fake('local');

        // 1. Pesanan masuk dari website publik
        $this->post('/pesan', [
            'name'          => 'Budi Santoso',
            'whatsapp'      => '081234567890',
            'customer_type' => 'umkm',
            'is_express'    => false,
            'brief'         => 'Butuh desain kemasan kopi arabika 250g.',
        ])->assertRedirect('/pesan/terkirim');

        $reqNotif = AdminNotification::where('type', 'order_request')->first();
        $this->assertNotNull($reqNotif);
        $this->assertStringContainsString('Budi Santoso', $reqNotif->message);

        // 2. Pesanan dibuat -> pembayaran QRIS masuk -> proses diupdate karyawan
        $fadila = Employee::whereHas('user', fn ($q) => $q->where('email', 'fadila@desaininaja.com'))->firstOrFail();
        $order = $this->createOrder([
            'status'      => 'menunggu_dp',
            'total_price' => 200000,
            'designer_id' => $fadila->id,
        ]);

        $this->assertDatabaseHas('admin_notifications', [
            'type'     => 'order_created',
            'order_id' => $order->id,
        ]);

        // Pelanggan kirim bukti pembayaran QRIS
        $this->post('/bayar/' . $order->public_token . '/konfirmasi', [
            'payer_name' => 'Budi QRIS',
            'proof'      => UploadedFile::fake()->image('qris.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admin_notifications', [
            'type'     => 'payment_confirmation',
            'order_id' => $order->id,
        ]);

        // Bendahara mencatat / menyetujui pembayaran -> memicu payment_recorded & process_updated
        $conf = \App\Models\PaymentConfirmation::where('order_id', $order->id)->firstOrFail();
        $this->as('ifan@desaininaja.com')
            ->post('/konfirmasi-pembayaran/' . $conf->id . '/setujui')
            ->assertRedirect('/pesanan/' . $order->id);

        $this->assertDatabaseHas('admin_notifications', [
            'type'     => 'payment_recorded',
            'order_id' => $order->id,
        ]);

        // Desainer (karyawan) mengupdate status proses ke sedang_dikerjakan
        $this->as('fadila@desaininaja.com')
            ->post('/pesanan/' . $order->id . '/status', [
                'status' => 'sedang_dikerjakan',
            ])->assertRedirect('/pesanan/' . $order->id);

        $processNotif = AdminNotification::where('type', 'process_updated')
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($processNotif);
        $this->assertStringContainsString('Sedang dikerjakan', $processNotif->message);
    }

    public function test_notifications_are_strictly_admin_only_on_web_and_api(): void
    {
        $order = $this->createOrder(['status' => 'menunggu_dp', 'total_price' => 150000]);
        $notif = AdminNotification::orderByDesc('id')->firstOrFail();

        $admin = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();
        $bendahara = User::where('email', 'ifan@desaininaja.com')->firstOrFail();
        $karyawan = User::where('email', 'fadila@desaininaja.com')->firstOrFail();

        // Non-admin ditolak di semua route web & api notifikasi
        foreach (['ifan@desaininaja.com', 'fadila@desaininaja.com'] as $email) {
            $this->as($email)->get('/admin/notifikasi')->assertForbidden();
            $this->as($email)->get('/admin/notifikasi/feed')->assertForbidden();
            $this->as($email)->post('/admin/notifikasi/' . $notif->id . '/baca')->assertForbidden();
            $this->as($email)->post('/admin/notifikasi/baca-semua')->assertForbidden();
        }

        // Dashboard web non-admin tidak merender lonceng/polling notifikasi admin
        $this->as('ifan@desaininaja.com')->get('/bendahara')
            ->assertOk()
            ->assertDontSee('data-admin-notif-bell', false);
        $this->as('fadila@desaininaja.com')->get('/karyawan')
            ->assertOk()
            ->assertDontSee('data-admin-notif-bell', false);

        // API Sanctum: hanya admin yang bisa akses & lihat unread_notifications
        $this->actingAs($bendahara, 'sanctum')->getJson('/api/v1/admin/notifications')->assertForbidden();
        $this->actingAs($karyawan, 'sanctum')->getJson('/api/v1/admin/notifications')->assertForbidden();
        $this->actingAs($bendahara, 'sanctum')->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('unread_notifications', null);

        // Admin bisa lihat lonceng di web, notif Windows + ringtone, feed, API, dan tandai dibaca
        $this->admin()->get('/admin')
            ->assertOk()
            ->assertSee('data-admin-notif-bell', false)
            ->assertSee('data-notif-test', false)
            ->assertSee('showWindowsNotification', false)
            ->assertSee('playRingtone', false);

        $this->admin()->get('/admin/notifikasi')
            ->assertOk()
            ->assertSee($order->order_no);

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('unread_notifications', AdminNotification::unread()->count());

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/notifications')
            ->assertOk()
            ->assertJsonPath('items.0.order_id', $order->id);

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/notifications/' . $notif->id . '/read')
            ->assertOk();
        $this->assertNotNull($notif->fresh()->read_at);

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
        $this->assertSame(0, AdminNotification::unread()->count());
    }
}
