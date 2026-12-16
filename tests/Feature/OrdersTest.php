<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrdersTest extends TestCase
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

    private function as(string $email): static
    {
        return $this->actingAs($this->user($email));
    }

    private function admin(): static
    {
        return $this->as('fakhriza@desaininaja.com');
    }

    private function posterId(): int
    {
        return (int) DB::table('services')->where('name', 'Poster / Feeds Promosi UMKM')->value('id');
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            '_once' => (string) Str::uuid(), 'customer_id' => '', 'new_name' => 'Warung Uji', 'new_phone' => '081234500001', 'new_segment' => 'umkm',
            'status' => 'menunggu_pengerjaan', 'deadline' => now()->addDays(3)->toDateString(), 'brief' => 'Poster promo menu.',
            'items' => [['service_id' => $this->posterId(), 'qty' => 1, 'unit_price' => 40000, 'description' => '']],
        ], $o);
    }

    private function createOrder(array $o = []): Order
    {
        $this->admin()->post('/pesanan', $this->payload($o))->assertSessionHasNoErrors();

        return Order::where('order_no', 'not like', 'DA-H-%')->latest('id')->firstOrFail();
    }

    public function test_admin_creates_order_with_number_items_total_and_audit(): void
    {
        $order = $this->createOrder(['is_express' => 1]);

        $this->assertMatchesRegularExpression('/^DA-\d{4}-\d{4}$/', $order->order_no);
        $this->assertSame('manual', $order->source);
        $this->assertTrue($order->is_express);
        $this->assertSame(50000, $order->total_price); // 40.000 + express 10.000 dari layanan tambahan
        $this->assertSame(2, DB::table('order_items')->where('order_id', $order->id)->count());
        $this->assertSame(50000, (int) DB::table('order_items')->where('order_id', $order->id)->sum('subtotal'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.created', 'entity_type' => 'Order', 'entity_id' => $order->id]);
        $this->assertSame('6281234500001', Customer::find($order->customer_id)->phone);
    }

    public function test_double_submit_and_same_phone_do_not_duplicate(): void
    {
        $payload = $this->payload();
        $this->admin()->post('/pesanan', $payload);
        $this->admin()->post('/pesanan', $payload)->assertRedirect('/pesanan'); // token sama
        $this->assertSame(1, Order::where('order_no', 'not like', 'DA-H-%')->count());

        // Pesanan kedua dengan nomor yang sama memakai pelanggan lama
        $this->admin()->post('/pesanan', $this->payload(['new_name' => 'Nama Lain']))->assertSessionHasNoErrors();
        $this->assertSame(2, Order::where('order_no', 'not like', 'DA-H-%')->count());
        $this->assertSame(1, DB::table('customers')->where('phone', '6281234500001')->count());
    }

    public function test_validation_failure_does_not_burn_the_token(): void
    {
        $payload = $this->payload(['items' => []]);
        $this->admin()->post('/pesanan', $payload)->assertSessionHasErrors('items');
        $payload['items'] = [['service_id' => $this->posterId(), 'qty' => 1, 'unit_price' => 40000]];
        $this->admin()->post('/pesanan', $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, Order::where('order_no', 'not like', 'DA-H-%')->count());
    }

    public function test_website_request_converts_once_and_links_to_order(): void
    {
        $this->post('/pesan', [
            'name' => 'Warung Web', 'whatsapp' => '081234500002', 'customer_type' => 'umkm', 'service_id' => $this->posterId(),
            'brief' => 'Poster promo menu baru ukuran feeds.', 'deadline' => now()->addDays(2)->toDateString(),
        ]);
        $req = OrderRequest::sole();

        $this->admin()->get('/pesanan/baru?permintaan='.$req->id)->assertOk()->assertSee($req->request_no);

        $this->admin()->post('/pesanan', $this->payload(['from_request' => $req->id, 'new_name' => 'Warung Web', 'new_phone' => '081234500002', 'status' => 'menunggu_konfirmasi']))
            ->assertSessionHasNoErrors();

        $order = Order::where('order_no', 'not like', 'DA-H-%')->sole();
        $req->refresh();
        $this->assertSame('web', $order->source);
        $this->assertSame('dijadikan_pesanan', $req->status);
        $this->assertSame($order->id, (int) $req->order_id);
        $this->assertSame('web', Customer::find($order->customer_id)->source);

        // Tidak bisa dikonversi dua kali
        $this->admin()->post('/pesanan', $this->payload(['from_request' => $req->id]))->assertSessionHasErrors('from_request');
        $this->assertSame(1, Order::where('order_no', 'not like', 'DA-H-%')->count());
    }

    public function test_status_flow_revision_limit_and_cancel_reason(): void
    {
        $order = $this->createOrder();
        $go = fn (string $to, array $extra = []) => $this->admin()->post("/pesanan/{$order->id}/status", ['status' => $to] + $extra);

        $go('selesai')->assertSessionHasErrors('status');          // loncat status ditolak
        $go('sedang_dikerjakan')->assertSessionHasNoErrors();

        for ($i = 1; $i <= 3; $i++) {
            $go('menunggu_qc')->assertSessionHasNoErrors();
            $go('menunggu_revisi')->assertSessionHasNoErrors();
            $go('sedang_dikerjakan')->assertSessionHasNoErrors();
            $this->assertSame($i, (int) $order->fresh()->revision_count);
        }
        $go('menunggu_qc');
        $go('menunggu_revisi')->assertSessionHasErrors('status');  // revisi ke-4 ditolak
        $this->assertSame(3, (int) $order->fresh()->revision_count);

        $go('dibatalkan')->assertSessionHasErrors('reason');
        $go('dibatalkan', ['reason' => 'Pelanggan membatalkan'])->assertSessionHasNoErrors();
        $fresh = $order->fresh();
        $this->assertSame('dibatalkan', $fresh->status);
        $this->assertNotNull($fresh->cancelled_at);
        $go('sedang_dikerjakan')->assertSessionHasErrors('status'); // status akhir tidak bisa dibuka lagi
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_changed', 'entity_id' => $order->id]);
    }

    public function test_items_are_locked_once_work_starts(): void
    {
        $order = $this->createOrder(['status' => 'menunggu_konfirmasi']);
        $edit = fn (int $price) => $this->admin()->put("/pesanan/{$order->id}", [
            'brief' => 'Brief baru', 'items' => [['service_id' => $this->posterId(), 'qty' => 1, 'unit_price' => $price]],
        ])->assertSessionHasNoErrors();

        $edit(45000);
        $this->assertSame(45000, (int) $order->fresh()->total_price);

        $this->admin()->post("/pesanan/{$order->id}/status", ['status' => 'menunggu_pengerjaan']);
        $this->admin()->post("/pesanan/{$order->id}/status", ['status' => 'sedang_dikerjakan']);
        $edit(99000);
        $this->assertSame(45000, (int) $order->fresh()->total_price); // harga tidak berubah
        $this->assertSame('Brief baru', $order->fresh()->brief);
    }

    public function test_order_edit_can_change_customer_and_order_date(): void
    {
        $order = $this->createOrder();
        $replacement = $this->createOrder(['new_name' => 'Pelanggan Pengganti', 'new_phone' => '081234500002']);
        $orderedAt = today()->subDays(2)->toDateString();

        $this->admin()->put("/pesanan/{$order->id}", [
            'customer_id' => $replacement->customer_id,
            'ordered_at' => $orderedAt,
            'deadline' => now()->addDays(4)->toDateString(),
            'brief' => 'Brief diperbarui',
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame($replacement->customer_id, $order->customer_id);
        $this->assertSame($orderedAt, $order->ordered_at->toDateString());
        $this->assertSame('Brief diperbarui', $order->brief);
    }

    public function test_karyawan_works_only_on_own_orders_and_never_sees_price(): void
    {
        $fadila = $this->user('fadila@desaininaja.com')->employee;
        $della = $this->user('della@desaininaja.com')->employee;
        $mine = $this->createOrder(['designer_id' => $fadila->id, 'new_phone' => '081234500010']);
        $other = $this->createOrder(['designer_id' => $della->id, 'new_phone' => '081234500011', 'new_name' => 'Lain']);

        $this->as('fadila@desaininaja.com')->get("/pesanan/{$other->id}")->assertNotFound();
        $this->as('fadila@desaininaja.com')->post("/pesanan/{$other->id}/status", ['status' => 'sedang_dikerjakan'])->assertNotFound();

        $page = $this->as('fadila@desaininaja.com')->get("/pesanan/{$mine->id}")->assertOk();
        $page->assertDontSee('Rp40.000')->assertDontSee('6281234500010')->assertDontSee('Batalkan pesanan');
        $this->as('fadila@desaininaja.com')->get('/pesanan')->assertOk()->assertDontSee('Rp40.000')->assertDontSee($other->order_no);

        $this->as('fadila@desaininaja.com')->post("/pesanan/{$mine->id}/status", ['status' => 'sedang_dikerjakan'])->assertSessionHasNoErrors();
        $this->as('fadila@desaininaja.com')->post("/pesanan/{$mine->id}/status", ['status' => 'selesai'])->assertSessionHasErrors('status');
        $this->as('fadila@desaininaja.com')->post("/pesanan/{$mine->id}/status", ['status' => 'dibatalkan', 'reason' => 'x'])->assertSessionHasErrors('status');
        $this->assertSame('sedang_dikerjakan', $mine->fresh()->status);

        $this->as('fadila@desaininaja.com')->get('/pesanan/baru')->assertForbidden();
        $this->as('fadila@desaininaja.com')->post('/pesanan', $this->payload())->assertForbidden();
        $this->as('fadila@desaininaja.com')->get("/pesanan/{$mine->id}/ubah")->assertForbidden();
        $this->as('fadila@desaininaja.com')->get('/pelanggan')->assertForbidden();
    }

    public function test_bendahara_can_view_but_not_change(): void
    {
        $order = $this->createOrder();

        $this->as('ifan@desaininaja.com')->get('/pesanan')->assertOk()->assertSee('Rp40.000');
        $this->as('ifan@desaininaja.com')->get("/pesanan/{$order->id}")->assertOk();
        $this->as('ifan@desaininaja.com')->get('/pelanggan')->assertOk();
        $this->as('ifan@desaininaja.com')->get('/pesanan/baru')->assertForbidden();
        $this->as('ifan@desaininaja.com')->post("/pesanan/{$order->id}/status", ['status' => 'sedang_dikerjakan'])->assertSessionHasErrors('status');
        $this->as('ifan@desaininaja.com')->get('/pelanggan/baru')->assertForbidden();
    }

    public function test_customers_crud_and_unique_phone(): void
    {
        $this->admin()->post('/pelanggan', ['name' => 'Pelanggan A', 'phone' => '0812-3450-0099', 'segment' => 'umkm'])->assertSessionHasNoErrors();
        $c = Customer::where('name', 'Pelanggan A')->firstOrFail();
        $this->assertSame('6281234500099', $c->phone);

        $this->admin()->post('/pelanggan', ['name' => 'Pelanggan B', 'phone' => '081234500099', 'segment' => 'umum'])->assertSessionHasErrors('phone');
        $this->admin()->put("/pelanggan/{$c->id}", ['name' => 'Pelanggan A2', 'phone' => '081234500099', 'segment' => 'mahasiswa'])->assertSessionHasNoErrors();
        $this->assertSame('Pelanggan A2', $c->fresh()->name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.updated', 'entity_id' => $c->id]);
    }

    public function test_historical_orders_remain_visible_and_untouched(): void
    {
        $this->admin()->get('/pesanan')->assertOk()->assertSee('DA-H-01');
        $this->assertSame(10, Order::where('order_no', 'like', 'DA-H-%')->count());
        $total = Order::where('order_no', 'like', 'DA-H-%')->sum('total_price');
        $this->createOrder();
        $this->assertSame((int) $total, (int) Order::where('order_no', 'like', 'DA-H-%')->sum('total_price'));
    }

    public function test_only_admin_can_delete_order_history_and_ledger_stays_intact(): void
    {
        $fadila = Employee::whereHas('user', fn ($q) => $q->where('email', 'fadila@desaininaja.com'))->firstOrFail();

        $activeOrder = $this->createOrder(['status' => 'menunggu_dp', 'designer_id' => $fadila->id]);
        $cancelledOrder = $this->createOrder(['status' => 'menunggu_dp']);
        $this->admin()->post("/pesanan/{$cancelledOrder->id}/status", [
            'status' => 'dibatalkan',
            'reason' => 'Dibatalkan pelanggan',
        ])->assertSessionHasNoErrors();

        $cashBefore = app(LedgerService::class)->summary()['cash'];

        // Non-admin ditolak & tidak melihat tombol hapus
        $this->as('ifan@desaininaja.com')->get("/pesanan/{$cancelledOrder->id}")
            ->assertOk()
            ->assertDontSee('Hapus pesanan');
        $this->as('ifan@desaininaja.com')->delete("/pesanan/{$cancelledOrder->id}")->assertForbidden();
        $this->as('ifan@desaininaja.com')->post('/pesanan/bersihkan-riwayat')->assertForbidden();

        $this->as('fadila@desaininaja.com')->get("/pesanan/{$activeOrder->id}")
            ->assertOk()
            ->assertDontSee('Hapus pesanan');
        $this->as('fadila@desaininaja.com')->delete("/pesanan/{$activeOrder->id}")->assertForbidden();
        $this->as('fadila@desaininaja.com')->post('/pesanan/bersihkan-riwayat')->assertForbidden();

        // Admin melihat bagian riwayat pesanan di dashboard
        $this->admin()->get('/admin')
            ->assertOk()
            ->assertSee('Riwayat pesanan')
            ->assertSee($cancelledOrder->order_no)
            ->assertSee('Hapus semua riwayat');

        // Hapus satu riwayat pesanan (soft delete)
        $this->admin()->from('/admin')
            ->delete("/pesanan/{$cancelledOrder->id}")
            ->assertRedirect('/admin');

        $this->assertSoftDeleted('orders', ['id' => $cancelledOrder->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.deleted', 'entity_id' => $cancelledOrder->id]);

        // Bersihkan semua sisa riwayat (termasuk data historis); pesanan aktif tetap aman
        $this->admin()->from('/admin')
            ->post('/pesanan/bersihkan-riwayat')
            ->assertRedirect('/admin');

        $this->assertNotSoftDeleted('orders', ['id' => $activeOrder->id]);
        $this->assertSame(0, Order::whereIn('status', ['selesai', 'dibatalkan'])->count());
        $this->assertSame(0, Order::where('is_historical', true)->count());
        $this->assertSame($cashBefore, app(LedgerService::class)->summary()['cash']);
    }
}
