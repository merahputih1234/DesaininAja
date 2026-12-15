<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('secretary_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('route_name', 150);
            $table->string('method', 10);
            $table->text('uri');
            $table->longText('payload');
            $table->json('files')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('review_note')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });

        DB::table('roles')->where('name', 'karyawan')->update(['label' => 'Tim', 'updated_at' => now()]);
        DB::table('roles')->updateOrInsert(
            ['name' => 'sekretaris'],
            ['label' => 'Sekretaris', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $secretaryRoleId = DB::table('roles')->where('name', 'sekretaris')->value('id');
        if ($secretaryRoleId && DB::table('users')->where('role_id', $secretaryRoleId)->exists()) {
            throw new RuntimeException('Tidak dapat menghapus peran Sekretaris karena masih digunakan akun.');
        }

        Schema::dropIfExists('secretary_approval_requests');
        if ($secretaryRoleId) {
            DB::table('roles')->where('id', $secretaryRoleId)->delete();
        }
        DB::table('roles')->where('name', 'karyawan')->update(['label' => 'Karyawan', 'updated_at' => now()]);
    }
};
