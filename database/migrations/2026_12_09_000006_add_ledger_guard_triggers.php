<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Lapisan pengaman di level database: baris kas yang sudah disetujui tidak bisa
 * di-UPDATE/DELETE bahkan lewat SQL langsung. Baris is_historical boleh di-UPDATE
 * agar seeder data historis tetap bisa dijalankan ulang (idempoten).
 * Kegagalan pemasangan trigger MySQL dicatat sebagai peringatan; pada PostgreSQL
 * kegagalan menghentikan migration agar proteksi ledger tidak hilang diam-diam.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION guard_financial_transaction_mutation()
                RETURNS trigger
                LANGUAGE plpgsql
                AS $$
                BEGIN
                    IF TG_OP = 'DELETE' THEN
                        RAISE EXCEPTION 'Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.';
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

            DB::unprepared("CREATE TRIGGER ft_block_delete BEFORE DELETE ON financial_transactions
                FOR EACH ROW SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Transaksi kas tidak boleh dihapus. Gunakan transaksi pembalik.'");

            DB::unprepared("CREATE TRIGGER ft_block_update BEFORE UPDATE ON financial_transactions
                FOR EACH ROW
                BEGIN
                    IF OLD.status <> 'pending' AND OLD.is_historical = 0 THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Transaksi kas permanen dan tidak boleh diubah. Gunakan transaksi pembalik.';
                    END IF;
                END");
        } catch (\Throwable $e) {
            Log::warning('Trigger pengaman ledger tidak terpasang: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS ft_guard_mutation ON financial_transactions');
            DB::unprepared('DROP FUNCTION IF EXISTS guard_financial_transaction_mutation()');

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS ft_block_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS ft_block_update');
    }
};
