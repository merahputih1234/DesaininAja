<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku besar kas. TIDAK BOLEH di-update/dihapus oleh aplikasi:
        // koreksi dilakukan dengan baris pembalik (reverses_id).
        Schema::create('financial_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('txn_no', 30)->unique();
            $t->date('transaction_date')->nullable()->index();   // null = belum diverifikasi
            $t->boolean('date_verified')->default(true);
            $t->foreignId('category_id')->constrained('transaction_categories');
            $t->string('direction', 3);                          // in | out
            $t->unsignedBigInteger('amount');                    // Rupiah, selalu positif
            $t->string('method', 20)->nullable();
            $t->string('counterparty')->nullable();              // nama pelanggan / penerima
            $t->text('description')->nullable();
            $t->foreignId('expense_category_id')->nullable()->constrained('expense_categories');
            $t->foreignId('order_id')->nullable()->constrained('orders');
            $t->foreignId('payment_id')->nullable()->unique()->constrained('payments');
            $t->foreignId('reverses_id')->nullable()->unique()->constrained('financial_transactions');
            $t->string('status', 12)->default('approved')->index(); // pending|approved|rejected
            $t->string('proof_path')->nullable();
            $t->string('source', 10)->default('manual');          // manual | ai
            $t->boolean('is_historical')->default(false);
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->dateTime('approved_at')->nullable();
            $t->timestamps();
            $t->index(['category_id', 'direction']);
        });
        DB::statement('ALTER TABLE financial_transactions ADD CONSTRAINT chk_ft_amount CHECK (amount > 0)');
        DB::statement("ALTER TABLE financial_transactions ADD CONSTRAINT chk_ft_direction CHECK (direction IN ('in','out'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
