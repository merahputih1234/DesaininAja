<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// portfolio_items dan testimonials sudah dibuat di Tahap 2; migrasi ini hanya menambah order_requests.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_requests', function (Blueprint $t) {
            $t->id();
            $t->string('request_no', 20)->nullable()->unique();
            $t->string('name', 100);
            $t->string('whatsapp', 20);
            $t->string('email', 150)->nullable();
            $t->string('customer_type', 20);
            $t->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $t->string('service_name', 100)->nullable();
            $t->boolean('is_express')->default(false);
            $t->date('deadline')->nullable();
            $t->text('brief');
            $t->string('reference_link', 255)->nullable();
            $t->string('status', 20)->default('baru')->index();
            $t->text('admin_note')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('handled_at')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_requests');
    }
};