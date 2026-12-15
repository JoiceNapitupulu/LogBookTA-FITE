<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logbooks', function (Blueprint $table) {
            $table->foreignId('janji_bimbingan_id')->nullable()->after('tugas_akhir_id')
                ->constrained('janji_bimbingan')->nullOnDelete();
        });

        Schema::table('batch_ta', function (Blueprint $table) {
            $table->unsignedTinyInteger('min_logbook_approved')->nullable();
        });

        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->string('persetujuan_pembimbing_1', 30)->nullable();
            $table->string('persetujuan_pembimbing_2', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            $table->dropColumn(['persetujuan_pembimbing_1', 'persetujuan_pembimbing_2']);
        });
        Schema::table('batch_ta', function (Blueprint $table) {
            $table->dropColumn('min_logbook_approved');
        });
        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('janji_bimbingan_id');
        });
    }
};
