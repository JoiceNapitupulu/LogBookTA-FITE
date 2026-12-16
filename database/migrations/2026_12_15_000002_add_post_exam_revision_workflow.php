<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->string('status_revisi', 30)->default('tidak_ada');
            $table->text('catatan_revisi_penguji')->nullable();
            $table->string('file_revisi_mahasiswa')->nullable();
            $table->string('link_revisi_mahasiswa')->nullable();
        });

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE tugas_akhir MODIFY status VARCHAR(30) NOT NULL DEFAULT 'proposal'");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE tugas_akhir DROP CONSTRAINT IF EXISTS tugas_akhir_status_check');
            DB::statement("ALTER TABLE tugas_akhir ALTER COLUMN status TYPE VARCHAR(30) USING status::text");
            DB::statement("ALTER TABLE tugas_akhir ADD CONSTRAINT tugas_akhir_status_check CHECK (status IN ('proposal', 'pengerjaan', 'sempro', 'seminar_ta', 'sidang_akhir', 'selesai', 'revisi', 'lulus_final'))");
        } else {
            Schema::table('tugas_akhir', function (Blueprint $table) {
                $table->string('status', 30)->default('proposal')->change();
            });
        }
    }

    public function down(): void
    {
        DB::table('tugas_akhir')->where('status', 'lulus_final')->update(['status' => 'selesai']);
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE tugas_akhir MODIFY status ENUM('proposal','pengerjaan','sempro','seminar_ta','sidang_akhir','selesai','revisi') NOT NULL DEFAULT 'proposal'");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE tugas_akhir DROP CONSTRAINT IF EXISTS tugas_akhir_status_check');
            DB::statement("ALTER TABLE tugas_akhir ALTER COLUMN status TYPE VARCHAR(30) USING status::text");
            DB::statement("ALTER TABLE tugas_akhir ADD CONSTRAINT tugas_akhir_status_check CHECK (status IN ('proposal', 'pengerjaan', 'sempro', 'seminar_ta', 'sidang_akhir', 'selesai', 'revisi'))");
        } else {
            Schema::table('tugas_akhir', function (Blueprint $table) {
                $table->enum('status', ['proposal', 'pengerjaan', 'sempro', 'seminar_ta', 'sidang_akhir', 'selesai', 'revisi'])
                    ->default('proposal')->change();
            });
        }

        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->dropColumn(['status_revisi', 'catatan_revisi_penguji', 'file_revisi_mahasiswa', 'link_revisi_mahasiswa']);
        });
    }
};
