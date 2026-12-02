<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Index lebih dulu supaya FK mahasiswa_id tetap punya index (MySQL error 1553).
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->index('mahasiswa_id', 'tugas_akhir_mahasiswa_id_index');
        });
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->dropUnique(['mahasiswa_id']);
            $table->unique(['mahasiswa_id', 'batch_ta_id', 'attempt'], 'ta_mhs_batch_attempt_unique');
            $table->timestamp('batch_restart_at')->nullable();
            $table->text('batch_restart_catatan')->nullable();
        });

        Schema::table('anggota_tugas_akhir', function (Blueprint $table) {
            $table->index('mahasiswa_id', 'anggota_ta_mahasiswa_id_index');
        });
        Schema::table('anggota_tugas_akhir', function (Blueprint $table) {
            $table->dropUnique(['mahasiswa_id']);
        });
    }

    public function down(): void
    {
        Schema::table('anggota_tugas_akhir', function (Blueprint $table) {
            $table->unique('mahasiswa_id');
        });
        Schema::table('anggota_tugas_akhir', function (Blueprint $table) {
            $table->dropIndex('anggota_ta_mahasiswa_id_index');
        });

        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->dropColumn(['batch_restart_at', 'batch_restart_catatan']);
            $table->unique('mahasiswa_id');
        });
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->dropUnique('ta_mhs_batch_attempt_unique');
            $table->dropIndex('tugas_akhir_mahasiswa_id_index');
        });
    }
};