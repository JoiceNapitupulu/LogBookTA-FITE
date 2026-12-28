<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->boolean('is_perpustakaan_clear')->default(false)->after('fase');
            $table->timestamp('perpustakaan_clear_at')->nullable()->after('is_perpustakaan_clear');
            $table->foreignId('perpustakaan_verified_by_user_id')
                ->nullable()
                ->after('perpustakaan_clear_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('catatan_perpustakaan')->nullable()->after('perpustakaan_verified_by_user_id');
        });

        Schema::table('arsip_tugas_akhir', function (Blueprint $table) {
            $table->timestamp('perpustakaan_clear_at')->nullable()->after('file_dokumen');
            $table->unique('tugas_akhir_id', 'arsip_tugas_akhir_tugas_akhir_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('arsip_tugas_akhir', function (Blueprint $table) {
            $table->dropUnique('arsip_tugas_akhir_tugas_akhir_id_unique');
            $table->dropColumn('perpustakaan_clear_at');
        });

        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->dropConstrainedForeignId('perpustakaan_verified_by_user_id');
            $table->dropColumn([
                'is_perpustakaan_clear',
                'perpustakaan_clear_at',
                'catatan_perpustakaan',
            ]);
        });
    }
};
