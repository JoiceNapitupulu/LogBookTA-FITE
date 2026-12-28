<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('batch_ta', 'prodi')) {
            Schema::table('batch_ta', function (Blueprint $table): void {
                $table->string('prodi', 80)->nullable()->after('tahun_ajaran');
                $table->index('prodi');
            });
        }

        $batches = DB::table('batch_ta')
            ->whereNull('prodi')
            ->get(['id', 'created_by']);

        foreach ($batches as $batch) {
            $prodi = null;

            if ($batch->created_by !== null) {
                $prodi = DB::table('dosen_profiles')
                    ->where('user_id', $batch->created_by)
                    ->value('prodi');
            }

            DB::table('batch_ta')
                ->where('id', $batch->id)
                ->update(['prodi' => $prodi ?: 'S1 Sistem Informasi']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('batch_ta', 'prodi')) {
            Schema::table('batch_ta', function (Blueprint $table): void {
                $table->dropIndex(['prodi']);
                $table->dropColumn('prodi');
            });
        }
    }
};
