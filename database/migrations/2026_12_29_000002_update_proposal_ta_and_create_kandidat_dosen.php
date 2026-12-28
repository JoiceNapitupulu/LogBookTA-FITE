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

        // Index batch_ta_id lebih dulu agar dropUnique tidak memicu MySQL Error 1553.
        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->index('batch_ta_id', 'proposal_batch_index');
        });

        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->dropUnique('proposal_batch_topik_mahasiswa_attempt_unique');
        });

        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->string('sumber_topik', 20)->default('dosen')->after('topik_ta_id');
        });

        if ($driver === 'sqlite') {
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->unsignedBigInteger('topik_ta_id')->nullable()->change();
            });
        } else {
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->dropForeign(['topik_ta_id']);
            });

            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->unsignedBigInteger('topik_ta_id')->nullable()->change();
            });

            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->foreign('topik_ta_id')
                    ->references('id')
                    ->on('topik_ta')
                    ->nullOnDelete();
            });
        }

        Schema::create('proposal_kandidat_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_ta_id')
                ->constrained('proposal_ta')
                ->cascadeOnDelete();
            $table->foreignId('dosen_id')
                ->constrained('dosen_profiles')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->string('status', 20)->default('menunggu');
            $table->text('catatan_review')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['proposal_ta_id', 'dosen_id'], 'proposal_kandidat_dosen_unique');
            $table->unique(['proposal_ta_id', 'urutan'], 'proposal_kandidat_urutan_unique');
            $table->index(['dosen_id', 'urutan', 'status'], 'proposal_kandidat_inbox_index');
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        Schema::dropIfExists('proposal_kandidat_dosen');

        if (DB::table('proposal_ta')->whereNull('topik_ta_id')->exists()) {
            throw new RuntimeException(
                'Rollback dibatalkan: terdapat proposal_ta dengan topik_ta_id NULL (topik mandiri / ronde extra).'
            );
        }

        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->dropColumn('sumber_topik');
        });

        if ($driver === 'sqlite') {
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->unsignedBigInteger('topik_ta_id')->nullable(false)->change();
            });
        } else {
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->dropForeign(['topik_ta_id']);
            });

            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->unsignedBigInteger('topik_ta_id')->nullable(false)->change();
            });

            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->foreign('topik_ta_id')
                    ->references('id')
                    ->on('topik_ta')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->unique(
                ['batch_ta_id', 'topik_ta_id', 'mahasiswa_id', 'attempt'],
                'proposal_batch_topik_mahasiswa_attempt_unique'
            );
        });

        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->dropIndex('proposal_batch_index');
        });
    }
};
