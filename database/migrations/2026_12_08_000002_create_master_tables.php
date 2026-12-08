<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users');
            $t->string('position', 100);
            $t->string('phone', 30)->nullable();
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->string('segment', 20)->default('umum')->index(); // umkm|mahasiswa|event|umum
            $t->string('source', 30)->nullable();                // whatsapp|instagram|referral|website
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedBigInteger('price_min');
            $t->unsignedBigInteger('price_max');
            $t->boolean('is_addon')->default(false);   // true = Express (tambahan)
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->text('description')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->timestamps();
        });

        // Menentukan bagaimana tiap jenis transaksi dihitung (data, bukan hard-code)
        Schema::create('transaction_categories', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name', 80);
            $t->string('default_direction', 3);        // in | out
            $t->boolean('is_revenue')->default(false); // memengaruhi pendapatan
            $t->boolean('is_expense')->default(false); // memengaruhi beban
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_categories');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('services');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('employees');
    }
};
