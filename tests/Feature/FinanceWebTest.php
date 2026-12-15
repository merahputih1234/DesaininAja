<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class FinanceWebTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function expense(array $o = []): array
    {
        return array_merge([
            '_once' => (string) Str::uuid(), 'category' => 'expense', 'transaction_date' => now()->toDateString(), 'amount' => 25000,
            'expense_category_id' => DB::table('expense_categories')->value('id'), 'method' => 'tunai', 'description' => 'Kuota internet',
        ], $o);
    }

    private function historicalTransaction(): FinancialTransaction
    {
        $admin = $this->user('fakhriza@desaininaja.com');

        return FinancialTransaction::forceCreate([
            'txn_no' => 'TRX-H-TEST',
            'transaction_date' => null,
            'date_verified' => false,
            'category_id' => DB::table('transaction_categories')->where('code', 'expense')->value('id'),
            'direction' => 'out',
            'amount' => 15000,
            'expense_category_id' => DB::table('expense_categories')->where('name', 'Iklan')->value('id'),
            'description' => 'Riwayat lama',
            'status' => 'approved',
            'source' => 'manual',
            'is_historical' => true,
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
    }

    public function test_bendahara_expense_is_approved_at_once_and_reduces_cash_and_profit(): void
    {
        $before = $this->summary();
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense())->assertSessionHasNoErrors();

        $txn = FinancialTransaction::latest('id')->firstOrFail();
        $this->assertSame('approved', $txn->status);
        $after = $this->summary();
        $this->assertSame($before['expense'] + 25000, $after['expense']);
        $this->assertSame($before['cash'] - 25000, $after['cash']);
        $this->assertSame($before['profit'] - 25000, $after['profit']);
        $this->as('ifan@desaininaja.com')->get('/keuangan')->assertOk()->assertSee($txn->txn_no)->assertSee('Rp25.000');
    }

    public function test_karyawan_submission_waits_for_admin_and_never_sees_the_ledger(): void
    {
        Storage::fake('local');
        $before = $this->summary();
        $this->as('fadila@desaininaja.com')->post('/keuangan/catat', $this->expense())->assertSessionHasErrors('proof');
        $this->as('fadila@desaininaja.com')->post('/keuangan/catat', $this->expense([
            'proof' => UploadedFile::fake()->image('nota.jpg', 300, 300),
        ]))->assertRedirect('/pengajuan');

        $txn = FinancialTransaction::latest('id')->firstOrFail();
        $this->assertSame('pending', $txn->status);
        $this->assertSame($before, $this->summary()); // belum memengaruhi kas

        $this->as('fadila@desaininaja.com')->get('/pengajuan')->assertOk()->assertSee($txn->txn_no)->assertSee('Menunggu admin');
        $this->as('fadila@desaininaja.com')->get('/keuangan')->assertForbidden();
        $this->as('fadila@desaininaja.com')->post("/keuangan/{$txn->id}/setujui")->assertForbidden();
        $this->as('della@desaininaja.com')->get('/pengajuan')->assertOk()->assertDontSee($txn->txn_no); // hanya milik sendiri

        $this->as('ifan@desaininaja.com')->post("/keuangan/{$txn->id}/setujui")->assertForbidden();
        $this->admin()->post("/keuangan/{$txn->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame($before['cash'] - 25000, $this->summary()['cash']);
        $this->admin()->post("/keuangan/{$txn->id}/setujui")->assertSessionHasErrors('transaction'); // tidak bisa dua kali
    }

    public function test_rejected_submission_never_counts(): void
    {
        $before = $this->summary();
        Storage::fake('local');
        $this->as('della@desaininaja.com')->post('/keuangan/catat', $this->expense([
            'proof' => UploadedFile::fake()->image('nota.jpg', 300, 300),
        ]));
        $txn = FinancialTransaction::latest('id')->firstOrFail();

        $this->admin()->post("/keuangan/{$txn->id}/tolak")->assertSessionHasNoErrors();
        $this->assertSame('rejected', $txn->fresh()->status);
        $this->assertSame($before, $this->summary());
    }

    public function test_only_admin_can_record_capital_and_withdrawal_and_neither_is_revenue_or_expense(): void
    {
        $before = $this->summary();
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense(['category' => 'capital_in', 'expense_category_id' => null]))->assertForbidden();
        $this->as('fadila@desaininaja.com')->post('/keuangan/catat', $this->expense(['category' => 'owner_withdrawal', 'expense_category_id' => null]))->assertForbidden();

        $this->admin()->post('/keuangan/catat', $this->expense(['category' => 'capital_in', 'expense_category_id' => null, 'amount' => 50000, 'description' => 'Tambahan modal']))->assertSessionHasNoErrors();
        $after = $this->summary();
        $this->assertSame($before['cash'] + 50000, $after['cash']);
        $this->assertSame($before['revenue'], $after['revenue']);
        $this->assertSame($before['profit'], $after['profit']);
    }

    public function test_double_submit_records_once_and_validation_works(): void
    {
        $payload = $this->expense();
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $payload);
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $payload);
        $this->assertSame(1, FinancialTransaction::where('description', 'Kuota internet')->count());

        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense(['transaction_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('transaction_date');
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense(['expense_category_id' => null]))->assertSessionHasErrors('expense_category_id');
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense(['description' => '']))->assertSessionHasErrors('description');
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense(['amount' => 0]))->assertSessionHasErrors('amount');
    }

    public function test_only_admin_can_reverse_an_expense_and_the_original_row_stays(): void
    {
        $before = $this->summary();
        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense());
        $txn = FinancialTransaction::latest('id')->firstOrFail();

        $this->as('ifan@desaininaja.com')->post("/keuangan/{$txn->id}/balik", ['reason' => 'salah'])->assertForbidden();
        $this->admin()->post("/keuangan/{$txn->id}/balik", [])->assertSessionHasErrors('reason');
        $this->admin()->post("/keuangan/{$txn->id}/balik", ['reason' => 'Salah catat'])->assertSessionHasNoErrors();

        $this->assertSame($before['cash'], $this->summary()['cash']);
        $this->assertDatabaseHas('financial_transactions', ['id' => $txn->id, 'amount' => 25000, 'status' => 'approved']);
        $this->assertDatabaseHas('financial_transactions', ['reverses_id' => $txn->id]);
    }

    public function test_expense_proof_visibility(): void
    {
        Storage::fake('local');
        $this->as('fadila@desaininaja.com')->post('/keuangan/catat', $this->expense(['proof' => UploadedFile::fake()->image('nota.jpg', 300, 300)]))->assertSessionHasNoErrors();
        $txn = FinancialTransaction::latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($txn->proof_path);

        $this->as('fadila@desaininaja.com')->get("/bukti/transaksi/{$txn->id}")->assertOk();   // pembuat
        $this->as('ifan@desaininaja.com')->get("/bukti/transaksi/{$txn->id}")->assertOk();     // bendahara
        $this->admin()->get("/bukti/transaksi/{$txn->id}")->assertOk();
        $this->as('della@desaininaja.com')->get("/bukti/transaksi/{$txn->id}")->assertForbidden(); // karyawan lain
    }

    public function test_admin_can_edit_and_delete_historical_transaction(): void
    {
        $txn = $this->historicalTransaction();

        $this->admin()->get('/keuangan')
            ->assertOk()
            ->assertSee(route('finance.edit', $txn->id), false)
            ->assertSee('Hapus');

        $this->admin()->get("/keuangan/{$txn->id}/ubah")
            ->assertOk()
            ->assertSee('Edit riwayat transaksi');

        $capitalInId = (int) DB::table('transaction_categories')->where('code', 'capital_in')->value('id');
        $this->admin()->put("/keuangan/{$txn->id}", [
            'category_id' => $capitalInId,
            'transaction_date' => now()->toDateString(),
            'amount' => 32000,
            'expense_category_id' => null,
            'method' => 'tunai',
            'counterparty' => 'Toko Uji',
            'description' => 'Keterangan histori diperbarui',
        ])->assertRedirect('/keuangan')->assertSessionHasNoErrors();

        $txn->refresh();
        $this->assertSame($capitalInId, (int) $txn->category_id);
        $this->assertSame('in', $txn->direction);
        $this->assertSame(32000, $txn->amount);
        $this->assertSame('Keterangan histori diperbarui', $txn->description);
        $this->assertTrue($txn->date_verified);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'transaction.updated',
            'entity_type' => 'FinancialTransaction',
            'entity_id' => $txn->id,
        ]);

        $this->admin()->delete("/keuangan/{$txn->id}")
            ->assertRedirect('/keuangan')
            ->assertSessionHas('status', "Riwayat transaksi {$txn->txn_no} dihapus.");

        $this->assertModelMissing($txn);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'transaction.deleted',
            'entity_type' => 'FinancialTransaction',
            'entity_id' => $txn->id,
        ]);
    }

    public function test_edit_historical_transaction_proof_syncs_with_linked_payment(): void
    {
        Storage::fake('local');
        $order = $this->createOrder();
        $admin = $this->user('fakhriza@desaininaja.com');
        $oldProofPath = 'proofs/payments/bukti-lama.jpg';
        Storage::disk('local')->put($oldProofPath, 'old proof');
        $payment = Payment::create([
            'order_id' => $order->id,
            'type' => 'dp',
            'amount' => 20000,
            'received_at' => now()->toDateString(),
            'method' => 'tunai',
            'proof_path' => $oldProofPath,
            'status' => 'verified',
            'verified_by' => $admin->id,
        ]);
        $txn = FinancialTransaction::forceCreate([
            'txn_no' => 'TRX-H-PAYMENT',
            'transaction_date' => now()->toDateString(),
            'date_verified' => true,
            'category_id' => DB::table('transaction_categories')->where('code', 'income_dp')->value('id'),
            'direction' => 'in',
            'amount' => 20000,
            'method' => 'tunai',
            'description' => 'DP pesanan historis',
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'proof_path' => $oldProofPath,
            'status' => 'approved',
            'source' => 'order',
            'is_historical' => true,
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $this->admin()->put("/keuangan/{$txn->id}", [
            'category_id' => $txn->category_id,
            'transaction_date' => $txn->transaction_date?->toDateString(),
            'amount' => $txn->amount,
            'expense_category_id' => null,
            'method' => $txn->method,
            'counterparty' => $txn->counterparty,
            'description' => 'Bukti pembayaran diperbarui',
            'proof' => UploadedFile::fake()->image('bukti-baru.png', 300, 300),
        ])->assertRedirect('/keuangan')->assertSessionHasNoErrors();

        $txn->refresh();
        $payment->refresh();
        $this->assertSame($txn->proof_path, $payment->proof_path);
        Storage::disk('local')->assertExists($txn->proof_path);
        Storage::disk('local')->assertMissing($oldProofPath);
    }

    public function test_historical_expense_update_requires_expense_category(): void
    {
        $txn = $this->historicalTransaction();
        $expenseCategoryId = (int) DB::table('transaction_categories')->where('code', 'expense')->value('id');

        $this->admin()->put("/keuangan/{$txn->id}", [
            'category_id' => $expenseCategoryId,
            'transaction_date' => null,
            'amount' => 20000,
            'expense_category_id' => null,
            'method' => null,
            'counterparty' => null,
            'description' => 'Pengeluaran tanpa kategori',
        ])->assertSessionHasErrors('expense_category_id');

        $txn->refresh();
        $this->assertSame(15000, $txn->amount);
        $this->assertSame('Riwayat lama', $txn->description);
    }

    public function test_only_admin_can_manage_historical_transactions_and_live_rows_are_protected(): void
    {
        $historical = $this->historicalTransaction();

        $this->as('ifan@desaininaja.com')->get("/keuangan/{$historical->id}/ubah")->assertForbidden();
        $this->as('ifan@desaininaja.com')->put("/keuangan/{$historical->id}", [
            'category_id' => $historical->category_id,
            'amount' => 1,
            'description' => 'Tidak boleh',
        ])->assertForbidden();
        $this->as('ifan@desaininaja.com')->delete("/keuangan/{$historical->id}")->assertForbidden();

        $this->as('ifan@desaininaja.com')->post('/keuangan/catat', $this->expense())->assertSessionHasNoErrors();
        $live = FinancialTransaction::latest('id')->firstOrFail();

        $this->admin()->get("/keuangan/{$live->id}/ubah")->assertNotFound();
        $this->admin()->put("/keuangan/{$live->id}", [
            'category_id' => $live->category_id,
            'amount' => 1,
            'description' => 'Tidak boleh',
        ])->assertNotFound();
        $this->admin()->delete("/keuangan/{$live->id}")->assertNotFound();

        $this->assertModelExists($historical);
        $this->assertModelExists($live);
    }
}
