<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dp_creates_exactly_one_ledger_row_and_moves_order_forward(): void
    {
        $before = $this->summary();
        $order = $this->createOrder();

        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload())->assertSessionHasNoErrors();

        $payment = DB::table('payments')->where('order_id', $order->id)->sole();
        $this->assertSame('dp', $payment->type);
        $this->assertSame('verified', $payment->status);

        $txn = DB::table('financial_transactions as f')->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->where('f.payment_id', $payment->id)->select('f.*', 'c.code')->sole();
        $this->assertSame('income_dp', $txn->code);
        $this->assertSame('in', $txn->direction);
        $this->assertSame(20000, (int) $txn->amount);
        $this->assertSame('approved', $txn->status);
        $this->assertSame($order->id, (int) $txn->order_id);

        $after = $this->summary();
        $this->assertSame($before['revenue'] + 20000, $after['revenue']);
        $this->assertSame($before['cash'] + 20000, $after['cash']);
        $this->assertSame('menunggu_pengerjaan', $order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.recorded', 'entity_id' => $payment->id]);
    }

    public function test_amount_rules_duplicates_and_fully_paid(): void
    {
        $order = $this->createOrder();
        $pay = fn (array $o) => $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload($o));

        $pay(['amount' => 60000])->assertSessionHasErrors('amount');                    // melebihi tagihan
        $pay(['amount' => 15000])->assertSessionHasNoErrors();
        $pay(['amount' => 5000])->assertSessionHasErrors('type');                       // DP kedua ditolak
        $pay(['type' => 'pelunasan', 'amount' => 20000])->assertSessionHasErrors('amount'); // sisa 25.000
        $pay(['type' => 'pelunasan', 'amount' => 25000])->assertSessionHasNoErrors();
        $pay(['type' => 'pelunasan', 'amount' => 1000])->assertSessionHasErrors('amount'); // sudah lunas

        $this->assertSame(2, DB::table('payments')->where('order_id', $order->id)->count());
        $this->assertSame(2, DB::table('financial_transactions')->where('order_id', $order->id)->count());
    }

    public function test_double_submit_records_once(): void
    {
        $order = $this->createOrder();
        $payload = $this->payload();

        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $payload);
        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $payload)->assertRedirect("/pesanan/{$order->id}");

        $this->assertSame(1, DB::table('payments')->where('order_id', $order->id)->count());
        $this->assertSame(1, DB::table('financial_transactions')->where('order_id', $order->id)->count());
    }

    public function test_roles_for_recording_and_reversing(): void
    {
        $order = $this->createOrder(['designer_id' => $this->user('fadila@desaininaja.com')->employee->id]);
        $this->app['auth']->forgetGuards();   // lepas sesi admin dari createOrder
        $this->post("/pesanan/{$order->id}/pembayaran", $this->payload())->assertRedirect(); // tamu
        $this->as('fadila@desaininaja.com')->post("/pesanan/{$order->id}/pembayaran", $this->payload())->assertForbidden();
        $this->assertSame(0, DB::table('payments')->where('order_id', $order->id)->count());

        $this->as('ifan@desaininaja.com')->post("/pesanan/{$order->id}/pembayaran", $this->payload())->assertSessionHasNoErrors();
        $payment = DB::table('payments')->where('order_id', $order->id)->sole();
        $this->assertSame($this->user('ifan@desaininaja.com')->id, (int) $payment->verified_by);

        $this->as('ifan@desaininaja.com')->post("/pembayaran/{$payment->id}/balik", ['reason' => 'salah'])->assertForbidden();
        $this->as('fadila@desaininaja.com')->post("/pembayaran/{$payment->id}/balik", ['reason' => 'salah'])->assertForbidden();
    }

    public function test_reverse_restores_totals_and_allows_recording_again(): void
    {
        $before = $this->summary();
        $order = $this->createOrder();
        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload());
        $payment = DB::table('payments')->where('order_id', $order->id)->sole();

        $this->admin()->post("/pembayaran/{$payment->id}/balik", [])->assertSessionHasErrors('reason');
        $this->admin()->post("/pembayaran/{$payment->id}/balik", ['reason' => 'Salah nominal'])->assertSessionHasNoErrors();

        $this->assertSame('reversed', DB::table('payments')->where('id', $payment->id)->value('status'));
        $this->assertSame($before['revenue'], $this->summary()['revenue']);
        $this->assertSame($before['cash'], $this->summary()['cash']);
        $this->assertSame(1, DB::table('financial_transactions')->where('reverses_id', DB::table('financial_transactions')->where('payment_id', $payment->id)->value('id'))->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.reversed', 'entity_id' => $payment->id]);

        // sudah dibalik: tidak bisa dibalik lagi
        $this->admin()->post("/pembayaran/{$payment->id}/balik", ['reason' => 'lagi'])->assertSessionHasErrors('payment');

        // dan DP yang benar bisa dicatat ulang
        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload(['amount' => 25000]))->assertSessionHasNoErrors();
        $this->assertSame($before['revenue'] + 25000, $this->summary()['revenue']);
        $this->assertSame(2, DB::table('payments')->where('order_id', $order->id)->count());
    }

    public function test_order_cannot_be_completed_until_fully_paid(): void
    {
        $order = $this->createOrder(['status' => 'menunggu_pengerjaan']);
        foreach (['sedang_dikerjakan', 'menunggu_qc', 'menunggu_pelunasan'] as $to) {
            $this->admin()->post("/pesanan/{$order->id}/status", ['status' => $to])->assertSessionHasNoErrors();
        }

        $this->admin()->post("/pesanan/{$order->id}/status", ['status' => 'selesai'])->assertSessionHasErrors('status');
        $this->assertSame('menunggu_pelunasan', $order->fresh()->status);

        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload(['type' => 'pelunasan', 'amount' => 40000]))->assertSessionHasNoErrors();
        $this->admin()->post("/pesanan/{$order->id}/status", ['status' => 'selesai'])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $order->fresh()->status);
    }

    public function test_cancelled_order_keeps_dp_as_revenue_until_it_is_refunded(): void
    {
        $before = $this->summary();
        $order = $this->createOrder();
        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload());
        $this->admin()->post("/pesanan/{$order->id}/status", ['status' => 'dibatalkan', 'reason' => 'Pelanggan batal'])->assertSessionHasNoErrors();

        $this->assertSame($before['revenue'] + 20000, $this->summary()['revenue']); // DP hangus tetap pendapatan
        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload(['type' => 'pelunasan', 'amount' => 20000]))->assertSessionHasErrors('amount');

        $payment = DB::table('payments')->where('order_id', $order->id)->sole();
        $this->admin()->post("/pembayaran/{$payment->id}/balik", ['reason' => 'Refund DP'])->assertSessionHasNoErrors();
        $this->assertSame($before['revenue'], $this->summary()['revenue']);
    }

    public function test_proof_is_stored_privately_and_only_finance_roles_can_open_it(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $order = $this->createOrder(['designer_id' => $this->user('fadila@desaininaja.com')->employee->id]);

        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload(['proof' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')]))->assertSessionHasErrors('proof');
        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload(['proof' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')]))->assertSessionHasErrors('proof');
        $this->assertSame(0, DB::table('payments')->where('order_id', $order->id)->count());

        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload(['proof' => UploadedFile::fake()->image('bukti.jpg', 200, 200)]))->assertSessionHasNoErrors();
        $payment = DB::table('payments')->where('order_id', $order->id)->sole();

        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->admin()->get("/bukti/pembayaran/{$payment->id}")->assertOk();
        $this->as('ifan@desaininaja.com')->get("/bukti/pembayaran/{$payment->id}")->assertOk();
        $this->as('fadila@desaininaja.com')->get("/bukti/pembayaran/{$payment->id}")->assertForbidden();
    }

    public function test_only_owner_can_upload_or_attach_payment_proof(): void
    {
        Storage::fake('local');
        $order = $this->createOrder();
        $proof = UploadedFile::fake()->image('bukti.jpg', 200, 200);

        $this->as('ifan@desaininaja.com')
            ->post("/pesanan/{$order->id}/pembayaran", $this->payload(['proof' => $proof]))
            ->assertForbidden();
        $this->assertSame(0, DB::table('payments')->where('order_id', $order->id)->count());

        $this->admin()->post("/pesanan/{$order->id}/pembayaran", $this->payload())->assertSessionHasNoErrors();
        $payment = DB::table('payments')->where('order_id', $order->id)->sole();

        $this->as('ifan@desaininaja.com')
            ->post("/pembayaran/{$payment->id}/bukti", ['proof' => UploadedFile::fake()->image('bukti-kedua.jpg', 200, 200)])
            ->assertForbidden();
        $this->assertNull(DB::table('payments')->where('id', $payment->id)->value('proof_path'));

        $before = $this->summary();
        $this->admin()
            ->post("/pembayaran/{$payment->id}/bukti", ['proof' => UploadedFile::fake()->create('bukti.exe', 10, 'application/x-msdownload')])
            ->assertSessionHasErrors('proof');
        $this->assertNull(DB::table('payments')->where('id', $payment->id)->value('proof_path'));

        $this->admin()
            ->post("/pembayaran/{$payment->id}/bukti", ['proof' => UploadedFile::fake()->image('bukti-owner.jpg', 200, 200)])
            ->assertSessionHasNoErrors();

        $payment = DB::table('payments')->where('id', $payment->id)->sole();
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $this->admin()
            ->post("/pembayaran/{$payment->id}/bukti", ['proof' => UploadedFile::fake()->image('bukti-pengganti.jpg', 200, 200)])
            ->assertSessionHasErrors('proof');
        $this->assertSame(1, count(Storage::disk('local')->allFiles('proofs/payments')));

        $this->assertSame($before, $this->summary());
        $this->assertSame(1, DB::table('payments')->where('order_id', $order->id)->count());
        $this->assertSame(1, DB::table('financial_transactions')->where('payment_id', $payment->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.proof_attached', 'entity_id' => $payment->id]);
    }

    public function test_designer_never_sees_payment_information(): void
    {
        $order = $this->createOrder(['designer_id' => $this->user('fadila@desaininaja.com')->employee->id]);
        $this->flushSession();

        $this->as('fadila@desaininaja.com')->get("/pesanan/{$order->id}")->assertOk()
            ->assertDontSee('Pembayaran')->assertDontSee('Rp20.000')->assertDontSee('Catat pembayaran');
    }
}
