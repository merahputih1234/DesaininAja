<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_no', 30)->unique();
            $t->foreignId('customer_id')->constrained('customers');
            $t->foreignId('designer_id')->nullable()->constrained('employees');
            $t->string('status', 30)->default('calon_pesanan')->index();
            $t->date('ordered_at')->index();
            $t->dateTime('deadline_at')->nullable();
            $t->text('brief')->nullable();
            $t->unsignedBigInteger('total_price')->default(0);
            $t->boolean('is_express')->default(false);
            $t->unsignedTinyInteger('revision_count')->default(0); // revisi mayor, maks 3
            $t->string('source', 30)->default('manual');           // manual|website|whatsapp|...
            $t->boolean('is_historical')->default(false);
            $t->dateTime('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
        DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_revision CHECK (revision_count <= 3)');

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('service_id')->constrained('services');
            $t->string('description')->nullable();
            $t->unsignedInteger('qty')->default(1);
            $t->unsignedBigInteger('unit_price');
            $t->boolean('is_express')->default(false);
            $t->unsignedBigInteger('subtotal');
            $t->timestamps();
        });

        Schema::create('order_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users');
            $t->string('type', 10);                    // brief|draft|final|other
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100)->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->timestamps();
        });

        Schema::create('order_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->unsignedTinyInteger('number');
            $t->text('notes')->nullable();
            $t->dateTime('requested_at');
            $t->dateTime('resolved_at')->nullable();
            $t->timestamps();
            $t->unique(['order_id', 'number']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders');
            $t->string('type', 12);                    // dp | pelunasan
            $t->unsignedBigInteger('amount');
            $t->date('received_at')->index();
            $t->string('method', 20)->nullable();      // tunai|transfer|qris|ewallet
            $t->string('proof_path')->nullable();
            $t->string('status', 12)->default('pending'); // pending|verified|rejected
            $t->foreignId('verified_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['order_id', 'type']);
        });
        DB::statement('ALTER TABLE payments ADD CONSTRAINT chk_payments_amount CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_revisions');
        Schema::dropIfExists('order_files');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
