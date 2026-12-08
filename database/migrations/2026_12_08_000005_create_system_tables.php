<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('type', 40);
            $t->string('title');
            $t->text('body')->nullable();
            $t->json('data')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('ai_chat_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('title')->nullable();
            $t->timestamps();
        });

        Schema::create('ai_chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('ai_chat_sessions')->cascadeOnDelete();
            $t->string('role', 10);                         // user | assistant
            $t->longText('content');
            $t->json('draft')->nullable();                  // draft transaksi (belum tersimpan)
            $t->string('draft_status', 12)->default('none'); // none|pending|confirmed|cancelled
            $t->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions');
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->string('action', 60)->index();
            $t->string('entity_type', 60)->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['entity_type', 'entity_id']);
        });

        Schema::create('business_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        // CMS website publik
        Schema::create('portfolio_items', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('category', 40)->nullable();
            $t->string('image_path')->nullable();
            $t->text('description')->nullable();
            $t->boolean('is_published')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('client_name');
            $t->text('content');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->boolean('is_published')->default(false);
            $t->timestamps();
        });

        Schema::create('site_contents', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_contents');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('business_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_chat_sessions');
        Schema::dropIfExists('notifications');
    }
};
