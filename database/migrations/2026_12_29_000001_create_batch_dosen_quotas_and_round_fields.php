<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_dosen_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_ta_id')
                ->constrained('batch_ta')
                ->cascadeOnDelete();
            $table->foreignId('dosen_id')
                ->constrained('dosen_profiles')
                ->cascadeOnDelete();
            $table->unsignedInteger('kuota_maks')->default(5);
            $table->unsignedInteger('sisa_kuota')->default(5);
            $table->timestamps();

            $table->unique(['batch_ta_id', 'dosen_id'], 'batch_dosen_quotas_unique');
        });

        Schema::table('batch_ta', function (Blueprint $table) {
            $table->string('ronde_aktif', 20)->nullable()->after('status');
            $table->timestamp('ronde_mulai_at')->nullable()->after('ronde_aktif');
            $table->timestamp('ronde_selesai_at')->nullable()->after('ronde_mulai_at');
        });
    }

    public function down(): void
    {
        Schema::table('batch_ta', function (Blueprint $table) {
            $table->dropColumn(['ronde_aktif', 'ronde_mulai_at', 'ronde_selesai_at']);
        });

        Schema::dropIfExists('batch_dosen_quotas');
    }
};
