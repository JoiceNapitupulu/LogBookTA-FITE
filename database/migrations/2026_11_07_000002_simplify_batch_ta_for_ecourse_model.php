<?php

use App\Models\BatchTa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('batch_ta', function (Blueprint $table) {
            $table->string('enroll_key', 32)->nullable()->change();
        });

        if (Schema::hasColumn('batch_ta', 'max_kuota_dospem')) {
            Schema::table('batch_ta', function (Blueprint $table) {
                $table->dropColumn('max_kuota_dospem');
            });
        }

        DB::table('batch_ta')
            ->whereNull('enroll_key')
            ->orWhere('enroll_key', '')
            ->update([
                'enroll_key' => null,
                'status' => 'tutup',
            ]);

        DB::table('batch_ta')
            ->whereNotNull('enroll_key')
            ->where('enroll_key', '!=', '')
            ->update([
                'status' => 'buka',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('batch_ta', 'max_kuota_dospem')) {
            Schema::table('batch_ta', function (Blueprint $table) {
                $table->unsignedTinyInteger('max_kuota_dospem')->default(2)->after('status');
            });
        }

        $nullRows = DB::table('batch_ta')->whereNull('enroll_key')->get();
        foreach ($nullRows as $row) {
            DB::table('batch_ta')
                ->where('id', $row->id)
                ->update(['enroll_key' => BatchTa::generateEnrollKey($row->tahun_ajaran)]);
        }

        Schema::table('batch_ta', function (Blueprint $table) {
            $table->string('enroll_key', 32)->nullable(false)->change();
        });
    }
};
