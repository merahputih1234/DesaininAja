<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        $this->installGuard(true);
    }

    public function down(): void
    {
        $this->installGuard(false);
    }

    private function installGuard(bool $allowHistoricalDelete): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            $deleteGuard = $allowHistoricalDelete
                ? "IF OLD.is_historical IS FALSE THEN RAISE EXCEPTION 'Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.'; END IF;"
                : "RAISE EXCEPTION 'Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.';";

            DB::unprepared(<<<SQL
                CREATE OR REPLACE FUNCTION guard_financial_transaction_mutation()
                RETURNS trigger
                LANGUAGE plpgsql
                AS $$
                BEGIN
                    IF TG_OP = 'DELETE' THEN
                        {$deleteGuard}
                        RETURN OLD;
                    END IF;

                    IF OLD.status <> 'pending' AND OLD.is_historical IS FALSE THEN
                        RAISE EXCEPTION 'Transaksi kas permanen dan tidak boleh diubah. Gunakan transaksi pembalik.';
                    END IF;

                    RETURN NEW;
                END;
                $$;
                SQL);
            DB::unprepared('DROP TRIGGER IF EXISTS ft_guard_mutation ON financial_transactions');
            DB::unprepared('CREATE TRIGGER ft_guard_mutation BEFORE UPDATE OR DELETE ON financial_transactions FOR EACH ROW EXECUTE FUNCTION guard_financial_transaction_mutation()');

            return;
        }

        if ($driver !== 'mysql') {
            return;
        }

        try {
            DB::unprepared('DROP TRIGGER IF EXISTS ft_block_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS ft_block_update');

            $deleteBody = $allowHistoricalDelete
                ? "IF OLD.is_historical = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.'; END IF;"
                : "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.';";

            DB::unprepared("CREATE TRIGGER ft_block_delete BEFORE DELETE ON financial_transactions
                FOR EACH ROW BEGIN {$deleteBody} END");

            DB::unprepared("CREATE TRIGGER ft_block_update BEFORE UPDATE ON financial_transactions
                FOR EACH ROW
                BEGIN
                    IF OLD.status <> 'pending' AND OLD.is_historical = 0 THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Transaksi kas permanen dan tidak boleh diubah. Gunakan transaksi pembalik.';
                    END IF;
                END");
        } catch (Throwable $e) {
            Log::warning('Trigger pengaman ledger tidak diperbarui: '.$e->getMessage());
        }
    }
};
