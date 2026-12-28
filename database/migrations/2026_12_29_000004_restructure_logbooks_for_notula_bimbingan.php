<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        Schema::table('logbooks', function (Blueprint $table) {
            $table->string('topik_progres', 255)->nullable()->after('tanggal');
            $table->string('tahap_seminar', 30)->nullable()->after('topik_progres');
            $table->text('notula_bimbingan')->nullable()->after('deskripsi_kegiatan');
        });

        if ($driver === 'sqlite') {
            Schema::table('logbooks', function (Blueprint $table) {
                $table->string('bab_progress', 100)->nullable()->change();
            });
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE logbooks MODIFY bab_progress VARCHAR(100) NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE logbooks DROP CONSTRAINT IF EXISTS logbooks_bab_progress_check');
            DB::statement('ALTER TABLE logbooks ALTER COLUMN bab_progress TYPE VARCHAR(100) USING bab_progress::text');
            DB::statement('ALTER TABLE logbooks ALTER COLUMN bab_progress DROP NOT NULL');
        }

        DB::table('logbooks')
            ->whereNull('notula_bimbingan')
            ->update(['notula_bimbingan' => DB::raw('deskripsi_kegiatan')]);

        DB::table('logbooks')
            ->whereNull('topik_progres')
            ->whereNotNull('bab_progress')
            ->update(['topik_progres' => DB::raw('bab_progress')]);
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropColumn(['topik_progres', 'tahap_seminar', 'notula_bimbingan']);
        });

        if (! DB::table('logbooks')->whereNull('bab_progress')->exists()) {
            if ($driver === 'sqlite') {
                Schema::table('logbooks', function (Blueprint $table) {
                    $table->string('bab_progress', 100)->nullable(false)->change();
                });
            } elseif ($driver === 'mysql') {
                DB::statement('ALTER TABLE logbooks MODIFY bab_progress VARCHAR(100) NOT NULL');
            } elseif ($driver === 'pgsql') {
                DB::statement('ALTER TABLE logbooks ALTER COLUMN bab_progress SET NOT NULL');
            }
        }
    }
};
