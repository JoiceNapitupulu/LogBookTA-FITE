<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tugas_akhir_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_akhir_id')->constrained('tugas_akhir')->cascadeOnDelete();
            $table->string('judul_baru')->nullable();
            $table->foreignId('dosen_pembimbing_baru_id')->nullable()->constrained('dosen_profiles')->nullOnDelete();
            $table->string('alasan', 1500);
            $table->string('status', 30)->default('menunggu_persetujuan');
            $table->boolean('persetujuan_pembimbing')->default(false);
            $table->foreignId('disetujui_koordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_akhir_change_requests');
    }
};
