<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->string('verification_token', 64)->nullable()->unique()->after('status');
            $table->foreignId('approved_by')->nullable()->after('verification_token')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        // Isi token verifikasi untuk Surat Tugas yang sudah Approved sebelumnya
        $approvedIds = DB::table('letters')
            ->where('status', 'Approved')
            ->whereNull('verification_token')
            ->pluck('id');

        foreach ($approvedIds as $id) {
            DB::table('letters')
                ->where('id', $id)
                ->update([
                    'verification_token' => bin2hex(random_bytes(16)),
                    'approved_at' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['verification_token', 'approved_by', 'approved_at']);
        });
    }
};
