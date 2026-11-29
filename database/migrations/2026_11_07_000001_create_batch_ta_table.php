<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('batch_ta', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('tahun_ajaran', 20);
            $table->text('deskripsi')->nullable();
            $table->string('enroll_key', 32)->unique();
            $table->string('status', 20)->default('draft');
            $table->unsignedTinyInteger('max_kuota_dospem')->default(2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_ta');
    }
};
