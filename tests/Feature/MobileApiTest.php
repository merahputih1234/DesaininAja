<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class MobileApiTest extends TestCase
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

    private function orderFor(string $designerEmail, array $o = []): Order
    {
        $order = $this->createOrder(['designer_id' => $this->user($designerEmail)->employee->id, 'status' => 'menunggu_pengerjaan'] + $o);
        app('auth')->forgetGuards(); // lepaskan pengguna web dari createOrder

        return $order;
    }

    public function test_new_endpoints_require_a_token(): void
    {
        $order = $this->orderFor('fadila@desaininaja.com');
        app('auth')->forgetGuards();

        foreach ([['get', '/api/v1/dashboard'], ['get', '/api/v1/lookups'], ['get', "/api/v1/orders/{$order->id}/workflow"], ['post', "/api/v1/orders/{$order->id}/status"],
            ['post', "/api/v1/orders/{$order->id}/payments"], ['post', '/api/v1/finance/expenses'], ['post', "/api/v1/orders/{$order->id}/files"]] as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_dashboard_is_scoped_per_role(): void
    {
        $order = $this->orderFor('fadila@desaininaja.com');
        app('auth')->forgetGuards();

        $admin = $this->api('fakhriza@desaininaja.com')->getJson('/api/v1/dashboard')->assertOk()->json();
        $this->assertSame('admin', $admin['role']);
        $this->assertSame(607500, $admin['finance']['revenue']);
        $this->assertSame(647500, $admin['finance']['cash']);
        $this->assertArrayHasKey('unpaid_orders', $admin['finance']);
        $this->assertNotNull($admin['web_requests_new']);

        $kar = $this->api('fadila@desaininaja.com')->getJson('/api/v1/dashboard')->assertOk()->json();
        $this->assertSame('karyawan', $kar['role']);
        $this->assertNull($kar['finance']);
        $this->assertNull($kar['web_requests_new']);
        $this->assertSame(1, $kar['orders']['open']);   // hanya pesanan miliknya yang masih berjalan
        $this->assertSame($order->id, $kar['orders']['next_order_id']);

        $this->api('della@desaininaja.com')->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('orders.open', 1); // pesanan historis Salsa M. masih menunggu pelunasan
        $this->api('ifan@desaininaja.com')->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('finance.cash', 647500);
    }

    public function test_lookups(): void
    {
        $this->api('fadila@desaininaja.com')->getJson('/api/v1/lookups')->assertOk()
            ->assertJsonPath('payment_methods.transfer', 'Transfer')->assertJsonPath('order_statuses.selesai', 'Selesai')
            ->assertJsonPath('expense_kinds', ['expense' => 'Pengeluaran'])->assertJsonPath('max_revisions', 3);
        $this->assertCount(3, $this->api('fakhriza@desaininaja.com')->getJson('/api/v1/lookups')->json('expense_kinds'));
    }

    public function test_workflow_hides_payments_from_designer_and_other_designers_get_404(): void
    {
        $order = $this->orderFor('fadila@desaininaja.com');

        $mine = $this->api('fadila@desaininaja.com')->getJson("/api/v1/orders/{$order->id}/workflow")->assertOk();
        $mine->assertJsonPath('payments', null)->assertJsonPath('upload_types', ['design']);
        $this->assertSame(['sedang_dikerjakan'], array_column($mine->json('order.allowed_next'), 'status'));
        $this->assertStringNotContainsString('40000', $mine->getContent());

        $this->api('della@desaininaja.com')->getJson("/api/v1/orders/{$order->id}/workflow")->assertNotFound();

        $admin = $this->api('fakhriza@desaininaja.com')->getJson("/api/v1/orders/{$order->id}/workflow")->assertOk();
        $this->assertSame(40000, $admin->json('payments.remaining'));
        $this->assertTrue($admin->json('payments.can_record'));
        $this->assertContains('dibatalkan', array_column($admin->json('order.allowed_next'), 'status'));
    }

    public function test_status_transitions_over_api_follow_the_same_rules(): void
    {
        $order = $this->orderFor('fadila@desaininaja.com');

        $this->api('fadila@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/status", ['status' => 'selesai'])->assertStatus(422);
        $this->api('fadila@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/status", ['status' => 'sedang_dikerjakan'])
            ->assertOk()->assertJsonPath('order.status', 'sedang_dikerjakan')->assertJsonPath('order.allowed_next.0.status', 'menunggu_qc');
        $this->api('della@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/status", ['status' => 'menunggu_qc'])->assertNotFound();
        $this->api('ifan@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/status", ['status' => 'menunggu_qc'])->assertStatus(422);

        $this->api('fakhriza@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/status", ['status' => 'dibatalkan'])->assertStatus(422); // alasan wajib
        $this->api('fakhriza@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/status", ['status' => 'dibatalkan', 'reason' => 'Batal'])->assertOk();
    }

    public function test_payment_over_api_is_idempotent_and_role_protected(): void
    {
        $before = $this->summary();
        $order = $this->orderFor('fadila@desaininaja.com', ['status' => 'menunggu_dp']);
        $body = ['type' => 'dp', 'amount' => 20000, 'received_at' => now()->toDateString(), 'method' => 'transfer'];
        $url = "/api/v1/orders/{$order->id}/payments";

        $this->api('fadila@desaininaja.com')->postJson($url, $body)->assertForbidden();

        $first = $this->api('ifan@desaininaja.com')->postJson($url, $body, ['Idempotency-Key' => 'abc-1'])->assertCreated();
        $first->assertJsonPath('payment.status', 'verified')->assertJsonPath('remaining', 20000)->assertJsonPath('order_status', 'menunggu_pengerjaan')->assertJsonPath('duplicate', false);

        $again = $this->api('ifan@desaininaja.com')->postJson($url, $body, ['Idempotency-Key' => 'abc-1'])->assertOk();
        $again->assertJsonPath('duplicate', true);
        $this->assertSame($first->json('payment.id'), $again->json('payment.id'));
        $this->assertSame(1, DB::table('payments')->where('order_id', $order->id)->count());
        $this->assertSame($before['cash'] + 20000, $this->summary()['cash']);

        $this->api('ifan@desaininaja.com')->postJson($url, ['amount' => 99999999] + $body)->assertStatus(422);
    }

    public function test_reverse_payment_over_api_is_admin_only(): void
    {
        $before = $this->summary();
        $order = $this->orderFor('fadila@desaininaja.com', ['status' => 'menunggu_dp']);
        $id = $this->api('fakhriza@desaininaja.com')->postJson("/api/v1/orders/{$order->id}/payments", ['type' => 'dp', 'amount' => 20000, 'received_at' => now()->toDateString(), 'method' => 'tunai'])->json('payment.id');

        $this->api('ifan@desaininaja.com')->postJson("/api/v1/payments/{$id}/reverse", ['reason' => 'x'])->assertForbidden();
        $this->api('fakhriza@desaininaja.com')->postJson("/api/v1/payments/{$id}/reverse", [])->assertStatus(422);
        $this->api('fakhriza@desaininaja.com')->postJson("/api/v1/payments/{$id}/reverse", ['reason' => 'Salah catat'])->assertOk()->assertJsonPath('payment.status', 'reversed');
        $this->assertSame($before['cash'], $this->summary()['cash']);
    }

    public function test_payment_proof_is_private(): void
    {
        Storage::fake('local');
        $order = $this->orderFor('fadila@desaininaja.com', ['status' => 'menunggu_dp']);
        $id = $this->api('fakhriza@desaininaja.com')->post("/api/v1/orders/{$order->id}/payments", [
            'type' => 'dp', 'amount' => 20000, 'received_at' => now()->toDateString(), 'method' => 'transfer', 'proof' => UploadedFile::fake()->image('bukti.jpg', 200, 200),
        ], ['Accept' => 'application/json'])->assertCreated()->json('payment.id');

        $this->api('ifan@desaininaja.com')->get("/api/v1/payments/{$id}/proof")->assertOk();
        $this->api('fadila@desaininaja.com')->get("/api/v1/payments/{$id}/proof")->assertForbidden();
    }

    public function test_expense_over_api_by_role_with_idempotency(): void
    {
        Storage::fake('local');
        $before = $this->summary();
        $body = ['category' => 'expense', 'transaction_date' => now()->toDateString(), 'amount' => 25000,
            'expense_category_id' => DB::table('expense_categories')->value('id'), 'description' => 'Kuota internet'];

        $bendahara = $this->api('ifan@desaininaja.com')->postJson('/api/v1/finance/expenses', $body, ['Idempotency-Key' => 'k-1'])->assertCreated();
        $bendahara->assertJsonPath('transaction.status', 'approved')->assertJsonPath('duplicate', false);
        $this->api('ifan@desaininaja.com')->postJson('/api/v1/finance/expenses', $body, ['Idempotency-Key' => 'k-1'])->assertOk()->assertJsonPath('duplicate', true);
        $this->assertSame(1, FinancialTransaction::where('description', 'Kuota internet')->count());
        $this->assertSame($before['cash'] - 25000, $this->summary()['cash']);

        $this->api('fadila@desaininaja.com')->postJson('/api/v1/finance/expenses', $body, ['Idempotency-Key' => 'k-missing'])->assertStatus(422)->assertJsonValidationErrors('proof');
        $this->api('fadila@desaininaja.com')->post('/api/v1/finance/expenses', $body + [
            'proof' => UploadedFile::fake()->image('nota.jpg', 200, 200),
        ], ['Accept' => 'application/json', 'Idempotency-Key' => 'k-2'])->assertCreated()->assertJsonPath('transaction.status', 'pending');
        $this->assertSame($before['cash'] - 25000, $this->summary()['cash']); // pengajuan belum memengaruhi kas

        $this->api('ifan@desaininaja.com')->postJson('/api/v1/finance/expenses', ['category' => 'capital_in', 'expense_category_id' => null] + $body)->assertForbidden();
        $this->api('ifan@desaininaja.com')->postJson('/api/v1/finance/expenses', ['amount' => 0] + $body)->assertStatus(422);
        $this->api('ifan@desaininaja.com')->postJson('/api/v1/finance/expenses', ['transaction_date' => now()->addDay()->toDateString()] + $body)->assertStatus(422);
    }

    public function test_expense_proof_visibility(): void
    {
        Storage::fake('local');
        $id = $this->api('fadila@desaininaja.com')->post('/api/v1/finance/expenses', [
            'category' => 'expense', 'transaction_date' => now()->toDateString(), 'amount' => 10000, 'description' => 'Print',
            'expense_category_id' => DB::table('expense_categories')->value('id'), 'proof' => UploadedFile::fake()->image('nota.jpg', 200, 200),
        ], ['Accept' => 'application/json'])->assertCreated()->json('transaction.id');

        $this->api('fadila@desaininaja.com')->get("/api/v1/finance/transactions/{$id}/proof")->assertOk();
        $this->api('ifan@desaininaja.com')->get("/api/v1/finance/transactions/{$id}/proof")->assertOk();
        $this->api('della@desaininaja.com')->get("/api/v1/finance/transactions/{$id}/proof")->assertForbidden();
    }

    public function test_file_upload_and_download_over_api(): void
    {
        Storage::fake('local');
        $order = $this->orderFor('fadila@desaininaja.com');
        $url = "/api/v1/orders/{$order->id}/files";
        $accept = ['Accept' => 'application/json'];

        $this->api('della@desaininaja.com')->post($url, ['type' => 'design', 'file' => UploadedFile::fake()->image('a.jpg')], $accept)->assertNotFound();
        $this->api('ifan@desaininaja.com')->post($url, ['type' => 'design', 'file' => UploadedFile::fake()->image('a.jpg')], $accept)->assertForbidden();
        $this->api('fadila@desaininaja.com')->post($url, ['type' => 'final', 'file' => UploadedFile::fake()->image('a.jpg')], $accept)->assertStatus(422);
        $this->api('fadila@desaininaja.com')->post($url, ['type' => 'design', 'file' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')], $accept)->assertStatus(422);

        $fileId = $this->api('fadila@desaininaja.com')->post($url, ['type' => 'design', 'file' => UploadedFile::fake()->image('desain.png', 300, 300)], $accept)
            ->assertCreated()->json('file.id');

        $this->api('fadila@desaininaja.com')->get("{$url}/{$fileId}")->assertOk();
        $this->api('della@desaininaja.com')->get("{$url}/{$fileId}")->assertNotFound();
        $this->assertSame('desain.png', $this->api('fakhriza@desaininaja.com')->getJson("/api/v1/orders/{$order->id}/workflow")->json('files.0.name'));
    }
}
