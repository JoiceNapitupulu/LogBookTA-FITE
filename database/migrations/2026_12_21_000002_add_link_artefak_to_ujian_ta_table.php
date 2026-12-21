<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            if (! Schema::hasColumn('ujian_ta', 'link_artefak')) {
                $table->string('link_artefak', 2048)->nullable()->after('file_persyaratan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian_ta', function (Blueprint $table) {
            if (Schema::hasColumn('ujian_ta', 'link_artefak')) {
                $table->dropColumn('link_artefak');
            }
        });
    }
};
