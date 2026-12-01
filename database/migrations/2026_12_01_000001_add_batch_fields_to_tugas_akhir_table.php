<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->foreignId('batch_ta_id')->nullable()->after('id')
                ->constrained('batch_ta')->nullOnDelete();
            $table->foreignId('proposal_ta_id')->nullable()->after('batch_ta_id')
                ->constrained('proposal_ta')->nullOnDelete();
            $table->unsignedInteger('attempt')->default(1)->after('proposal_ta_id');
            $table->string('fase', 30)->default('pre_ta')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tugas_akhir', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proposal_ta_id');
            $table->dropConstrainedForeignId('batch_ta_id');
            $table->dropColumn(['attempt', 'fase']);
        });
    }
};