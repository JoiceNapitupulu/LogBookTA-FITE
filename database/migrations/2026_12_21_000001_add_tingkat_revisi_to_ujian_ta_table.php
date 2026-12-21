<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            if (! Schema::hasColumn('ujian_ta', 'tingkat_revisi')) {
                $table->string('tingkat_revisi', 20)->nullable()->after('status_revisi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            if (Schema::hasColumn('ujian_ta', 'tingkat_revisi')) {
                $table->dropColumn('tingkat_revisi');
            }
        });
    }
};
