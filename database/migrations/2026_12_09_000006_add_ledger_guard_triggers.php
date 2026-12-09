<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Lapisan pengaman di level database: baris kas yang sudah disetujui tidak bisa
 * di-UPDATE/DELETE bahkan lewat SQL langsung. Baris is_historical boleh di-UPDATE
 * agar seeder data historis tetap bisa dijalankan ulang (idempoten).
 * Jika hosting tidak mengizinkan trigger, migration ini hanya mencatat peringatan;
 * guard di level aplikasi (model + service) tetap aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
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
        DB::unprepared('DROP TRIGGER IF EXISTS ft_block_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS ft_block_update');
    }
};
