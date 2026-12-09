<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Services\LedgerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SeedsDesaininaja;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase, SeedsDesaininaja;

    private LedgerService $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAll();
        $this->ledger = app(LedgerService::class);
    }

    private function expense(int $amount = 25000, ?string $key = null, string $who = 'ifan'): FinancialTransaction
    {
        return $this->ledger->record([
            'category' => 'expense',
            'amount' => $amount,
            'transaction_date' => now()->toDateString(),
            'expense_category_id' => $this->expenseCategoryId('Kuota internet'),
            'description' => 'Kuota internet',
            'idempotency_key' => $key,
        ], $this->person($who));
    }

    public function test_historical_totals_match_report(): void
    {
        $s = $this->ledger->summary();

        $this->assertSame(607500, $s['revenue']);
        $this->assertSame(60000, $s['expense']);
        $this->assertSame(547500, $s['profit']);
        $this->assertSame(647500, $s['cash']);
    }

    public function test_capital_is_not_revenue_and_owner_withdrawal_is_not_expense(): void
    {
        $before = $this->ledger->summary();

        $this->ledger->record([
            'category' => 'capital_in', 'amount' => 50000, 'transaction_date' => now()->toDateString(),
        ], $this->person('fakhriza'));
        $this->ledger->record([
            'category' => 'owner_withdrawal', 'amount' => 20000, 'transaction_date' => now()->toDateString(),
        ], $this->person('fakhriza'));

        $after = $this->ledger->summary();

        $this->assertSame($before['revenue'], $after['revenue']);
        $this->assertSame($before['expense'], $after['expense']);
        $this->assertSame($before['profit'], $after['profit']);
        $this->assertSame($before['cash'] + 30000, $after['cash']);
    }

    public function test_expense_by_bendahara_reduces_cash_and_profit(): void
    {
        $t = $this->expense(25000);

        $this->assertSame('approved', $t->status);
        $this->assertMatchesRegularExpression('/^TRX-\d{4}-\d{6}$/', $t->txn_no);

        $s = $this->ledger->summary();
        $this->assertSame(85000, $s['expense']);
        $this->assertSame(522500, $s['profit']);
        $this->assertSame(622500, $s['cash']);
    }

    public function test_reversal_restores_totals_and_cannot_be_repeated(): void
    {
        $before = $this->ledger->summary();
        $t = $this->expense(25000);

        $rev = $this->ledger->reverse($t, $this->person('fakhriza'), 'salah input');

        $this->assertSame('in', $rev->direction);
        $this->assertSame($t->id, $rev->reverses_id);
        $this->assertSame($before, $this->ledger->summary());

        // baris asli tetap ada dan tidak berubah
        $this->assertSame(25000, $t->fresh()->amount);

        $this->expectException(ValidationException::class);
        $this->ledger->reverse($t, $this->person('fakhriza'), 'ulang');
    }

    public function test_a_reversal_cannot_be_reversed(): void
    {
        $t = $this->expense(10000);
        $rev = $this->ledger->reverse($t, $this->person('fakhriza'), 'koreksi');

        $this->expectException(ValidationException::class);
        $this->ledger->reverse($rev, $this->person('fakhriza'), 'koreksi lagi');
    }

    public function test_same_idempotency_key_does_not_create_duplicate(): void
    {
        $count = FinancialTransaction::count();

        $a = $this->expense(12000, 'abc-123');
        $b = $this->expense(12000, 'abc-123');

        $this->assertSame($a->id, $b->id);
        $this->assertSame($count + 1, FinancialTransaction::count());
    }

    public function test_karyawan_expense_is_pending_until_admin_approves(): void
    {
        $before = $this->ledger->summary();
        $t = $this->expense(15000, null, 'fadila');

        $this->assertSame('pending', $t->status);
        $this->assertSame($before, $this->ledger->summary(), 'pending tidak boleh memengaruhi kas');

        $this->ledger->approve($t, $this->person('fakhriza'));

        $after = $this->ledger->summary();
        $this->assertSame($before['expense'] + 15000, $after['expense']);
        $this->assertSame($before['cash'] - 15000, $after['cash']);
    }

    public function test_rejected_expense_never_counts(): void
    {
        $before = $this->ledger->summary();
        $t = $this->expense(15000, null, 'della');
        $this->ledger->reject($t, $this->person('fakhriza'));

        $this->assertSame($before, $this->ledger->summary());
    }

    public function test_order_income_cannot_be_recorded_manually(): void
    {
        $this->expectException(ValidationException::class);
        $this->ledger->record([
            'category' => 'income_payment', 'amount' => 50000, 'transaction_date' => now()->toDateString(),
        ], $this->person('ifan'));
    }

    public function test_bendahara_cannot_record_capital(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->ledger->record([
            'category' => 'capital_in', 'amount' => 50000, 'transaction_date' => now()->toDateString(),
        ], $this->person('ifan'));
    }

    public function test_karyawan_can_only_submit_expenses(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->ledger->record([
            'category' => 'owner_withdrawal', 'amount' => 5000, 'transaction_date' => now()->toDateString(),
        ], $this->person('ronggo'));
    }

    public function test_model_blocks_update_and_delete_of_approved_rows(): void
    {
        $t = $this->expense(10000);

        try {
            $t->amount = 1;
            $t->save();
            $this->fail('Update seharusnya ditolak.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('permanen', $e->getMessage());
        }

        $this->expectException(\LogicException::class);
        $t->delete();
    }

    public function test_database_trigger_blocks_raw_sql_delete_and_update(): void
    {
        $t = $this->expense(10000);

        try {
            \DB::table('financial_transactions')->where('id', $t->id)->update(['amount' => 1]);
            $this->fail('UPDATE lewat SQL langsung seharusnya ditolak trigger.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('permanen', $e->getMessage());
        }

        $this->expectException(QueryException::class);
        \DB::table('financial_transactions')->where('id', $t->id)->delete();
    }

    public function test_period_summary_excludes_undated_rows(): void
    {
        $s = $this->ledger->summary('2026-11-01', '2026-11-30');

        // pendapatan November: 40.000+30.000+50.000+22.500+90.000+45.000+100.000 = 377.500
        $this->assertSame(377500, $s['revenue']);
        $this->assertSame(0, $s['expense']);
        $this->assertSame(3, $s['undated_rows_excluded']);
    }
}
