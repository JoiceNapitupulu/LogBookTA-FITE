<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batch_ta', function (Blueprint $table) {
            $table->unsignedInteger('min_notula_sempro')->nullable()->after('min_logbook_approved');
            $table->unsignedInteger('min_notula_ta1')->nullable()->after('min_notula_sempro');
            $table->unsignedInteger('min_notula_semhas')->nullable()->after('min_notula_ta1');
            $table->unsignedInteger('min_notula_sidang')->nullable()->after('min_notula_semhas');
        });

        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->string('acc_revisi_penguji_1', 30)->default('menunggu')->after('status_revisi');
            $table->string('acc_revisi_penguji_2', 30)->default('menunggu')->after('acc_revisi_penguji_1');
            $table->string('acc_revisi_pembimbing', 30)->default('menunggu')->after('acc_revisi_penguji_2');
            $table->text('catatan_revisi_penguji_1')->nullable()->after('catatan_revisi_penguji');
            $table->text('catatan_revisi_penguji_2')->nullable()->after('catatan_revisi_penguji_1');
            $table->text('catatan_revisi_pembimbing')->nullable()->after('catatan_revisi_penguji_2');
            $table->boolean('is_hasil_terkunci')->default(false)->after('status_ujian');
            $table->decimal('nilai_angka', 5, 2)->nullable()->after('is_hasil_terkunci');
            $table->string('nilai_huruf', 5)->nullable()->after('nilai_angka');
            $table->string('cetak_h2_status', 30)->default('belum_diminta')->after('link_zoom');
            $table->timestamp('cetak_h2_requested_at')->nullable()->after('cetak_h2_status');
            $table->timestamp('cetak_h2_completed_at')->nullable()->after('cetak_h2_requested_at');
            $table->string('cetak_h2_catatan', 500)->nullable()->after('cetak_h2_completed_at');
        });

        Schema::table('tugas_akhir_change_requests', function (Blueprint $table) {
            $table->string('jenis_perubahan', 30)->default('judul')->after('tugas_akhir_id');
            $table->string('judul_lama', 255)->nullable()->after('jenis_perubahan');
        });
    }

    public function down(): void
    {
        Schema::table('tugas_akhir_change_requests', function (Blueprint $table) {
            $table->dropColumn(['jenis_perubahan', 'judul_lama']);
        });

        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->dropColumn([
                'acc_revisi_penguji_1',
                'acc_revisi_penguji_2',
                'acc_revisi_pembimbing',
                'catatan_revisi_penguji_1',
                'catatan_revisi_penguji_2',
                'catatan_revisi_pembimbing',
                'is_hasil_terkunci',
                'nilai_angka',
                'nilai_huruf',
                'cetak_h2_status',
                'cetak_h2_requested_at',
                'cetak_h2_completed_at',
                'cetak_h2_catatan',
            ]);
        });

        Schema::table('batch_ta', function (Blueprint $table) {
            $table->dropColumn([
                'min_notula_sempro',
                'min_notula_ta1',
                'min_notula_semhas',
                'min_notula_sidang',
            ]);
        });
    }
};
