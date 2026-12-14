<?php

use App\Services\QrisService;
use App\Support\QrisSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedBigInteger('dp_amount')->nullable()->after('total_price');
            $t->string('public_token', 64)->nullable()->unique()->after('dp_amount');
        });

        DB::table('orders')->whereNull('public_token')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                DB::table('orders')->where('id', $row->id)->update([
                    'public_token' => Str::random(32),
                ]);
            }
        });

        Schema::create('payment_confirmations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->string('type', 12); // dp | pelunasan
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('fee_amount')->default(0);
            $t->unsignedBigInteger('total_paid');
            $t->string('method', 20)->default('qris');
            $t->text('qris_payload')->nullable();
            $t->string('payer_name', 100);
            $t->string('notes', 500)->nullable();
            $t->string('proof_path');
            $t->string('status', 12)->default('pending')->index(); // pending | approved | rejected
            $t->string('rejection_reason', 255)->nullable();
            $t->foreignId('payment_id')->nullable()->constrained('payments');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->dateTime('reviewed_at')->nullable();
            $t->timestamps();
            $t->index(['order_id', 'status']);
        });

        $now = now();
        $defaults = [
            'qris_enabled'       => '1',
            'qris_static_string' => QrisService::DEFAULT_STATIC_QRIS,
            'qris_fee_type'      => 'none',
            'qris_fee_value'     => '0',
            'qris_dp_percent'    => '50',
            'qris_instructions'  => QrisSettings::DEFAULT_INSTRUCTIONS,
        ];

        foreach ($defaults as $key => $value) {
            if (! DB::table('business_settings')->where('key', $key)->exists()) {
                DB::table('business_settings')->insert([
                    'key'        => $key,
                    'value'      => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_confirmations');

        Schema::table('orders', function (Blueprint $t) {
            $t->dropUnique(['public_token']);
            $t->dropColumn(['dp_amount', 'public_token']);
        });
    }
};
