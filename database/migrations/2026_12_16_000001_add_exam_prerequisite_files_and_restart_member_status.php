<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->string('file_bukti_plagiarisme')->nullable();
            $table->string('file_persetujuan_naskah')->nullable();
        });

        Schema::table('anggota_tugas_akhir', function (Blueprint $table) {
            $table->string('status_keanggotaan', 20)->default('aktif');
            $table->timestamp('batch2_diputuskan_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('anggota_tugas_akhir', function (Blueprint $table) {
            $table->dropColumn(['status_keanggotaan', 'batch2_diputuskan_at']);
        });
        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->dropColumn(['file_bukti_plagiarisme', 'file_persetujuan_naskah']);
        });
    }
};
