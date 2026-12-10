<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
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

    public function test_bendahara_expense_is_approved_at_once_and_reduces_cash_and_profit(): void
    {
        $before = $this->summary();
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense())->assertSessionHasNoErrors();

        $txn = FinancialTransaction::latest('id')->firstOrFail();
        $this->assertSame('approved', $txn->status);
        $after = $this->summary();
        $this->assertSame($before['expense'] + 25000, $after['expense']);
        $this->assertSame($before['cash'] - 25000, $after['cash']);
        $this->assertSame($before['profit'] - 25000, $after['profit']);
        $this->as('ifan@desaininaja.test')->get('/keuangan')->assertOk()->assertSee($txn->txn_no)->assertSee('Rp25.000');
    }

    public function test_karyawan_submission_waits_for_admin_and_never_sees_the_ledger(): void
    {
        $before = $this->summary();
        $this->as('fadila@desaininaja.test')->post('/keuangan/catat', $this->expense())->assertRedirect('/pengajuan');

        $txn = FinancialTransaction::latest('id')->firstOrFail();
        $this->assertSame('pending', $txn->status);
        $this->assertSame($before, $this->summary()); // belum memengaruhi kas

        $this->as('fadila@desaininaja.test')->get('/pengajuan')->assertOk()->assertSee($txn->txn_no)->assertSee('Menunggu admin');
        $this->as('fadila@desaininaja.test')->get('/keuangan')->assertForbidden();
        $this->as('fadila@desaininaja.test')->post("/keuangan/{$txn->id}/setujui")->assertForbidden();
        $this->as('della@desaininaja.test')->get('/pengajuan')->assertOk()->assertDontSee($txn->txn_no); // hanya milik sendiri

        $this->as('ifan@desaininaja.test')->post("/keuangan/{$txn->id}/setujui")->assertForbidden();
        $this->admin()->post("/keuangan/{$txn->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame($before['cash'] - 25000, $this->summary()['cash']);
        $this->admin()->post("/keuangan/{$txn->id}/setujui")->assertSessionHasErrors('transaction'); // tidak bisa dua kali
    }

    public function test_rejected_submission_never_counts(): void
    {
        $before = $this->summary();
        $this->as('della@desaininaja.test')->post('/keuangan/catat', $this->expense());
        $txn = FinancialTransaction::latest('id')->firstOrFail();

        $this->admin()->post("/keuangan/{$txn->id}/tolak")->assertSessionHasNoErrors();
        $this->assertSame('rejected', $txn->fresh()->status);
        $this->assertSame($before, $this->summary());
    }

    public function test_only_admin_can_record_capital_and_withdrawal_and_neither_is_revenue_or_expense(): void
    {
        $before = $this->summary();
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense(['category' => 'capital_in', 'expense_category_id' => null]))->assertForbidden();
        $this->as('fadila@desaininaja.test')->post('/keuangan/catat', $this->expense(['category' => 'owner_withdrawal', 'expense_category_id' => null]))->assertForbidden();

        $this->admin()->post('/keuangan/catat', $this->expense(['category' => 'capital_in', 'expense_category_id' => null, 'amount' => 50000, 'description' => 'Tambahan modal']))->assertSessionHasNoErrors();
        $after = $this->summary();
        $this->assertSame($before['cash'] + 50000, $after['cash']);
        $this->assertSame($before['revenue'], $after['revenue']);
        $this->assertSame($before['profit'], $after['profit']);
    }

    public function test_double_submit_records_once_and_validation_works(): void
    {
        $payload = $this->expense();
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $payload);
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $payload);
        $this->assertSame(1, FinancialTransaction::where('description', 'Kuota internet')->count());

        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense(['transaction_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('transaction_date');
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense(['expense_category_id' => null]))->assertSessionHasErrors('expense_category_id');
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense(['description' => '']))->assertSessionHasErrors('description');
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense(['amount' => 0]))->assertSessionHasErrors('amount');
    }

    public function test_only_admin_can_reverse_an_expense_and_the_original_row_stays(): void
    {
        $before = $this->summary();
        $this->as('ifan@desaininaja.test')->post('/keuangan/catat', $this->expense());
        $txn = FinancialTransaction::latest('id')->firstOrFail();

        $this->as('ifan@desaininaja.test')->post("/keuangan/{$txn->id}/balik", ['reason' => 'salah'])->assertForbidden();
        $this->admin()->post("/keuangan/{$txn->id}/balik", [])->assertSessionHasErrors('reason');
        $this->admin()->post("/keuangan/{$txn->id}/balik", ['reason' => 'Salah catat'])->assertSessionHasNoErrors();

        $this->assertSame($before['cash'], $this->summary()['cash']);
        $this->assertDatabaseHas('financial_transactions', ['id' => $txn->id, 'amount' => 25000, 'status' => 'approved']);
        $this->assertDatabaseHas('financial_transactions', ['reverses_id' => $txn->id]);
    }

    public function test_expense_proof_visibility(): void
    {
        Storage::fake('local');
        $this->as('fadila@desaininaja.test')->post('/keuangan/catat', $this->expense(['proof' => UploadedFile::fake()->image('nota.jpg', 300, 300)]))->assertSessionHasNoErrors();
        $txn = FinancialTransaction::latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($txn->proof_path);

        $this->as('fadila@desaininaja.test')->get("/bukti/transaksi/{$txn->id}")->assertOk();   // pembuat
        $this->as('ifan@desaininaja.test')->get("/bukti/transaksi/{$txn->id}")->assertOk();     // bendahara
        $this->admin()->get("/bukti/transaksi/{$txn->id}")->assertOk();
        $this->as('della@desaininaja.test')->get("/bukti/transaksi/{$txn->id}")->assertForbidden(); // karyawan lain
    }
}
