<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembimbing_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_akhir_id')
                ->constrained('tugas_akhir')
                ->cascadeOnDelete();
            $table->foreignId('invited_by_dosen_id')
                ->constrained('dosen_profiles')
                ->cascadeOnDelete();
            $table->foreignId('invited_dosen_id')
                ->constrained('dosen_profiles')
                ->cascadeOnDelete();
            $table->string('status', 20)->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['invited_dosen_id', 'status'], 'pembimbing_inv_dosen_status_index');
        });

        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->string('kode_ta', 40)->nullable()->unique()->after('id');
            $table->foreignId('previous_tugas_akhir_id')
                ->nullable()
                ->after('proposal_ta_id')
                ->constrained('tugas_akhir')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_tugas_akhir_id');
            $table->dropUnique(['kode_ta']);
            $table->dropColumn('kode_ta');
        });

        Schema::dropIfExists('pembimbing_invitations');
    }
};
