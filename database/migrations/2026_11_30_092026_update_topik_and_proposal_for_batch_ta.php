<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_STATUSES = [
        'diajukan',
        'tahap1_direview',
        'lolos',
        'tidak_lolos',
    ];

    private const NEW_STATUSES = [
        'diajukan',
        'tahap1_direview',
        'lolos',
        'tidak_lolos',
        'diterima',
        'ditolak',
    ];

    /**
     * Jalankan migration.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (!in_array($driver, ['sqlite', 'mysql', 'pgsql'], true)) {
            throw new RuntimeException(
                "Database driver {$driver} belum didukung."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Tambahkan batch pada topik TA
        |--------------------------------------------------------------------------
        */
        Schema::table('topik_ta', function (Blueprint $table) {
            $table->foreignId('batch_ta_id')
                ->nullable()
                ->constrained('batch_ta')
                ->cascadeOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 2. Pivot multi dosen pembimbing
        |--------------------------------------------------------------------------
        */
        Schema::create('topik_ta_dosen', function (Blueprint $table) {
            $table->id();

            $table->foreignId('topik_ta_id')
                ->constrained('topik_ta')
                ->cascadeOnDelete();

            $table->foreignId('dosen_id')
                ->constrained('dosen_profiles')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('urutan')->default(1);

            $table->timestamps();

            $table->unique(
                ['topik_ta_id', 'dosen_id'],
                'topik_ta_dosen_unique'
            );

            $table->index(
                ['topik_ta_id', 'urutan'],
                'topik_ta_dosen_urutan_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 3. Pindahkan dosen utama lama ke pivot
        |--------------------------------------------------------------------------
        | Dosen utama dari topik_ta.dosen_id dipindahkan ke pivot
        | sebagai dosen dengan urutan pertama.
        |--------------------------------------------------------------------------
        */
        $legacyTopics = DB::table('topik_ta')
            ->whereNotNull('dosen_id')
            ->selectRaw(
                'id as topik_ta_id,
                dosen_id,
                1 as urutan,
                CURRENT_TIMESTAMP as created_at,
                CURRENT_TIMESTAMP as updated_at'
            );

        DB::table('topik_ta_dosen')->insertUsing(
            [
                'topik_ta_id',
                'dosen_id',
                'urutan',
                'created_at',
                'updated_at',
            ],
            $legacyTopics
        );

        /*
        |--------------------------------------------------------------------------
        | 4. Tambahkan kolom pendukung proposal
        |--------------------------------------------------------------------------
        */
        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->foreignId('batch_ta_id')
                ->nullable()
                ->constrained('batch_ta')
                ->cascadeOnDelete();

            $table->unsignedInteger('attempt')->default(1);

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('dosen_profiles')
                ->nullOnDelete();

            $table->text('catatan_review')->nullable();
        });

        /*
        |--------------------------------------------------------------------------
        | 5. Index proposal
        |--------------------------------------------------------------------------
        */
        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->index('topik_ta_id', 'proposal_topik_index');
            $table->index('mahasiswa_id', 'proposal_mahasiswa_index');
        });

        /*
        |--------------------------------------------------------------------------
        | 6. Hapus unique constraint lama
        |--------------------------------------------------------------------------
        */
        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->dropUnique(
                'proposal_ta_topik_ta_id_mahasiswa_id_unique'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 7. Unique constraint riwayat proposal
        |--------------------------------------------------------------------------
        */
        Schema::table('proposal_ta', function (Blueprint $table) {
            $table->unique(
                [
                    'batch_ta_id',
                    'topik_ta_id',
                    'mahasiswa_id',
                    'attempt',
                ],
                'proposal_batch_topik_mahasiswa_attempt_unique'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 8. Ubah status menjadi VARCHAR(30)
        |--------------------------------------------------------------------------
        */
        if ($driver === 'sqlite') {
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->string('status', 30)
                    ->default('diajukan')
                    ->change();
            });
        } elseif ($driver === 'mysql') {
            DB::statement("
                ALTER TABLE proposal_ta
                MODIFY status VARCHAR(30) NOT NULL DEFAULT 'diajukan'
            ");
        } elseif ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE proposal_ta
                DROP CONSTRAINT IF EXISTS proposal_ta_status_check
            ");

            DB::statement("
                ALTER TABLE proposal_ta
                ALTER COLUMN status TYPE VARCHAR(30)
                USING status::text
            ");

            DB::statement("
                ALTER TABLE proposal_ta
                ALTER COLUMN status SET DEFAULT 'diajukan'
            ");
        }

        /*
        |--------------------------------------------------------------------------
        | 9. Tabel anggota proposal
        |--------------------------------------------------------------------------
        */
        Schema::create('anggota_proposal_ta', function (Blueprint $table) {
            $table->id();

            $table->foreignId('proposal_ta_id')
                ->constrained('proposal_ta')
                ->cascadeOnDelete();

            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa_profiles')
                ->cascadeOnDelete();

            $table->string('peran', 30)->default('anggota');

            $table->timestamps();

            $table->unique(
                ['proposal_ta_id', 'mahasiswa_id'],
                'anggota_proposal_ta_unique'
            );
        });
    }

    /**
     * Batalkan migration.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if (!in_array($driver, ['sqlite', 'mysql', 'pgsql'], true)) {
            throw new RuntimeException(
                "Database driver {$driver} belum didukung."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Periksa status sebelum perubahan data
        |--------------------------------------------------------------------------
        */
        $unknownStatus = DB::table('proposal_ta')
            ->whereNotIn('status', self::NEW_STATUSES)
            ->value('status');

        if ($unknownStatus !== null) {
            throw new RuntimeException(
                "Rollback dibatalkan. Status '{$unknownStatus}' "
                . 'tidak dikenal.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Periksa duplikasi sebelum rollback
        |--------------------------------------------------------------------------
        */
        $duplicate = DB::table('proposal_ta')
            ->select('topik_ta_id', 'mahasiswa_id')
            ->groupBy('topik_ta_id', 'mahasiswa_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate) {
            throw new RuntimeException(
                'Rollback dibatalkan. Terdapat beberapa proposal '
                . 'dengan kombinasi topik dan mahasiswa yang sama. '
                . 'Periksa riwayat proposal terlebih dahulu.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Petakan status baru ke status lama
        |--------------------------------------------------------------------------
        */
        DB::table('proposal_ta')
            ->where('status', 'diterima')
            ->update(['status' => 'lolos']);

        DB::table('proposal_ta')
            ->where('status', 'ditolak')
            ->update(['status' => 'tidak_lolos']);

        /*
        |--------------------------------------------------------------------------
        | 4. Validasi status setelah pemetaan
        |--------------------------------------------------------------------------
        */
        $invalidStatus = DB::table('proposal_ta')
            ->whereNotIn('status', self::OLD_STATUSES)
            ->value('status');

        if ($invalidStatus !== null) {
            throw new RuntimeException(
                "Rollback dibatalkan. Status '{$invalidStatus}' "
                . 'belum dapat dipulihkan.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Hapus tabel anggota proposal
        |--------------------------------------------------------------------------
        */
        Schema::dropIfExists('anggota_proposal_ta');

        /*
        |--------------------------------------------------------------------------
        | 6. Rollback khusus SQLite dengan rebuild tabel
        |--------------------------------------------------------------------------
        */
        if ($driver === 'sqlite') {
            DB::statement("
                CREATE TABLE proposal_ta_rollback (
                    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,

                    topik_ta_id INTEGER NOT NULL,
                    mahasiswa_id INTEGER NOT NULL,

                    judul_proposal VARCHAR(255) NOT NULL,
                    ringkasan TEXT NULL,
                    file_proposal VARCHAR(255) NULL,
                    link_ecourse VARCHAR(500) NULL,

                    status VARCHAR CHECK (
                        status IN (
                            'diajukan',
                            'tahap1_direview',
                            'lolos',
                            'tidak_lolos'
                        )
                    ) NOT NULL DEFAULT 'diajukan',

                    catatan_dosen TEXT NULL,
                    tanggal_keputusan DATETIME NULL,

                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,

                    CONSTRAINT proposal_ta_rollback_topik_fk
                        FOREIGN KEY (topik_ta_id)
                        REFERENCES topik_ta(id)
                        ON DELETE CASCADE,

                    CONSTRAINT proposal_ta_rollback_mahasiswa_fk
                        FOREIGN KEY (mahasiswa_id)
                        REFERENCES mahasiswa_profiles(id)
                        ON DELETE CASCADE,

                    CONSTRAINT proposal_ta_rollback_unique
                        UNIQUE (topik_ta_id, mahasiswa_id)
                )
            ");

            DB::statement("
                INSERT INTO proposal_ta_rollback (
                    id,
                    topik_ta_id,
                    mahasiswa_id,
                    judul_proposal,
                    ringkasan,
                    file_proposal,
                    link_ecourse,
                    status,
                    catatan_dosen,
                    tanggal_keputusan,
                    created_at,
                    updated_at
                )
                SELECT
                    id,
                    topik_ta_id,
                    mahasiswa_id,
                    judul_proposal,
                    ringkasan,
                    file_proposal,
                    link_ecourse,
                    status,
                    catatan_dosen,
                    tanggal_keputusan,
                    created_at,
                    updated_at
                FROM proposal_ta
            ");

            DB::statement('DROP TABLE proposal_ta');

            DB::statement("
                ALTER TABLE proposal_ta_rollback
                RENAME TO proposal_ta
            ");
        } else {
            /*
            |--------------------------------------------------------------------------
            | 7. Hapus unique constraint baru
            |--------------------------------------------------------------------------
            */
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->dropUnique(
                    'proposal_batch_topik_mahasiswa_attempt_unique'
                );
            });

            /*
            |--------------------------------------------------------------------------
            | 8. Pulihkan tipe status MySQL/PostgreSQL
            |--------------------------------------------------------------------------
            */
            if ($driver === 'mysql') {
                DB::statement("
                    ALTER TABLE proposal_ta
                    MODIFY status ENUM(
                        'diajukan',
                        'tahap1_direview',
                        'lolos',
                        'tidak_lolos'
                    ) NOT NULL DEFAULT 'diajukan'
                ");
            } elseif ($driver === 'pgsql') {
                DB::statement("
                    ALTER TABLE proposal_ta
                    ALTER COLUMN status TYPE VARCHAR(255)
                    USING status::text
                ");

                DB::statement("
                    ALTER TABLE proposal_ta
                    ALTER COLUMN status SET DEFAULT 'diajukan'
                ");

                DB::statement("
                    ALTER TABLE proposal_ta
                    ADD CONSTRAINT proposal_ta_status_check
                    CHECK (
                        status IN (
                            'diajukan',
                            'tahap1_direview',
                            'lolos',
                            'tidak_lolos'
                        )
                    )
                ");
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Pulihkan unique constraint lama
            |--------------------------------------------------------------------------
            */
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->unique(
                    ['topik_ta_id', 'mahasiswa_id'],
                    'proposal_ta_topik_ta_id_mahasiswa_id_unique'
                );
            });

            /*
            |--------------------------------------------------------------------------
            | 10. Hapus index tambahan
            |--------------------------------------------------------------------------
            */
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->dropIndex('proposal_topik_index');
                $table->dropIndex('proposal_mahasiswa_index');
            });

            /*
            |--------------------------------------------------------------------------
            | 11. Hapus kolom tambahan proposal
            |--------------------------------------------------------------------------
            */
            Schema::table('proposal_ta', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reviewed_by');
                $table->dropColumn('catatan_review');
                $table->dropColumn('attempt');
                $table->dropConstrainedForeignId('batch_ta_id');
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 12. Hapus pivot multi dosen
        |--------------------------------------------------------------------------
        */
        Schema::dropIfExists('topik_ta_dosen');

        /*
        |--------------------------------------------------------------------------
        | 13. Hapus batch dari topik
        |--------------------------------------------------------------------------
        */
        Schema::table('topik_ta', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_ta_id');
        });
    }
};
