<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'kaprodi')->update(['role' => 'dosen']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 30)->default('mahasiswa')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'teaching_assistant')->update(['role' => 'dosen']);

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['mahasiswa', 'dosen', 'teaching_assistant', 'baak', 'kaprodi'])
                ->default('mahasiswa')->change();
        });
    }
};
