<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sebelumnya UNIQUE(order_id, type) mencegah DP/pelunasan ganda, tetapi juga membuat pembayaran yang salah
 * catat tidak bisa dicatat ulang setelah dibalik. Sekarang yang dijaga: satu pembayaran AKTIF per jenis per pesanan.
 * Pembayaran berstatus 'reversed' tidak ikut dihitung: partial unique index di PostgreSQL, kolom turunan di MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->index('order_id', 'payments_order_id_index'); // FK order_id sebelumnya memakai indeks unik lama
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropUnique('payments_order_id_type_unique');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX payments_active_key_unique ON payments (order_id, type) WHERE status IS DISTINCT FROM 'reversed'");

            return;
        }

        DB::statement("ALTER TABLE payments ADD COLUMN active_key VARCHAR(40) GENERATED ALWAYS AS (IF(status = 'reversed', NULL, CONCAT(order_id, ':', type))) VIRTUAL");
        DB::statement('CREATE UNIQUE INDEX payments_active_key_unique ON payments (active_key)');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS payments_active_key_unique');
        } else {
            DB::statement('DROP INDEX payments_active_key_unique ON payments');
            DB::statement('ALTER TABLE payments DROP COLUMN active_key');
        }

        Schema::table('payments', function (Blueprint $t) {
            $t->unique(['order_id', 'type'], 'payments_order_id_type_unique');
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropIndex('payments_order_id_index');
        });
    }
};
