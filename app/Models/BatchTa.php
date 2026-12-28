<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchTa extends Model
{
    use HasFactory;

    public const STATUS_BUKA = 'buka';

    public const STATUS_TUTUP = 'tutup';

    public const RONDE_1 = '1';

    public const RONDE_2 = '2';

    public const RONDE_3 = '3';

    public const RONDE_EXTRA = 'extra';

    public const RONDE_DITUTUP = 'ditutup';

    public const STATUS_LIST = [
        self::STATUS_BUKA,
        self::STATUS_TUTUP,
    ];

    public const PRODI_LIST = [
        'S1 Informatika',
        'S1 Sistem Informasi',
        'S1 Teknik Elektro',
    ];

    protected $table = 'batch_ta';

    protected $fillable = [
        'nama',
        'tahun_ajaran',
        'prodi',
        'deskripsi',
        'enroll_key',
        'status',
        'created_by',
        'min_logbook_approved',
        'min_notula_sempro',
        'min_notula_ta1',
        'min_notula_semhas',
        'min_notula_sidang',
        'ronde_aktif',
        'ronde_mulai_at',
        'ronde_selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'min_logbook_approved' => 'integer',
            'min_notula_sempro' => 'integer',
            'min_notula_ta1' => 'integer',
            'min_notula_semhas' => 'integer',
            'min_notula_sidang' => 'integer',
            'ronde_mulai_at' => 'datetime',
            'ronde_selesai_at' => 'datetime',
        ];
    }

    /**
     * Minimal notula bimbingan berstatus 'disetujui' untuk setiap tahap seminar.
     */
    public function minNotulaForStage(string $jenisUjian): int
    {
        return match ($jenisUjian) {
            UjianTa::JENIS_UJIAN_SEMINAR_PROPOSAL => $this->min_notula_sempro
                ?? (($this->min_logbook_approved !== null && (int) $this->min_logbook_approved !== 8)
                    ? (int) $this->min_logbook_approved
                    : 4),
            UjianTa::JENIS_UJIAN_TA_1 => $this->min_notula_ta1 ?? (int) ($this->min_logbook_approved ?? 8),
            UjianTa::JENIS_UJIAN_SEMHAS => $this->min_notula_semhas ?? (int) ($this->min_logbook_approved ?? 8),
            UjianTa::JENIS_UJIAN_SIDANG_AKHIR => $this->min_notula_sidang ?? (int) ($this->min_logbook_approved ?? 8),
            default => (int) ($this->min_logbook_approved ?? 8),
        };
    }

    protected static function booted(): void
    {
        static::saving(function (self $batch): void {
            if (is_string($batch->enroll_key)) {
                $trimmed = trim($batch->enroll_key);
                $batch->enroll_key = $trimmed === '' ? null : $trimmed;
            } elseif ($batch->enroll_key === '') {
                $batch->enroll_key = null;
            }

            $batch->status = $batch->enroll_key !== null
                ? self::STATUS_BUKA
                : self::STATUS_TUTUP;

            if (blank($batch->prodi) && $batch->created_by !== null) {
                $batch->prodi = DosenProfile::where('user_id', $batch->created_by)->value('prodi');
            }
        });
    }

    /**
     * Koordinator TA pembuat ruang TA ini.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Kelompok Tugas Akhir yang berada pada periode tahun ajaran yang sama.
     */
    public function tugasAkhirPeriode(): HasMany
    {
        return $this->hasMany(TugasAkhir::class, 'tahun_ajaran', 'tahun_ajaran');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class, 'batch_ta_id');
    }

    public function mahasiswaProfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            MahasiswaProfile::class,
            'batch_enrollments',
            'batch_ta_id',
            'mahasiswa_id'
        )->withPivot('enrolled_at')->withTimestamps();
    }

    /**
     * Daftar topik TA yang terdaftar pada batch ini.
     */
    public function topikTa(): HasMany
    {
        return $this->hasMany(TopikTa::class, 'batch_ta_id');
    }

    /**
     * Alias relasi jamak untuk Laravel scoped route model binding ({batchTa}/topik/{topik}).
     */
    public function topiks(): HasMany
    {
        return $this->topikTa();
    }

    /**
     * Kuota bimbingan dosen khusus untuk ruang / tahun ajaran ini.
     */
    public function dosenQuotas(): HasMany
    {
        return $this->hasMany(BatchDosenQuota::class, 'batch_ta_id');
    }

    /**
     * Mengembalikan urutan kandidat (1, 2, atau 3) saat Ronde 1-3 aktif.
     */
    public function activeCandidateOrder(): ?int
    {
        if (in_array((string) $this->ronde_aktif, [self::RONDE_1, self::RONDE_2, self::RONDE_3], true)) {
            return (int) $this->ronde_aktif;
        }

        return null;
    }

    public function isRondeWindowActive(): bool
    {
        if ($this->ronde_mulai_at !== null && now()->lt($this->ronde_mulai_at)) {
            return false;
        }

        return $this->ronde_selesai_at === null || now()->lte($this->ronde_selesai_at);
    }

    public function isRondeExtraOpen(): bool
    {
        return $this->isBuka()
            && $this->ronde_aktif === self::RONDE_EXTRA
            && $this->isRondeWindowActive();
    }

    public function rondeLabel(): string
    {
        return match ((string) $this->ronde_aktif) {
            self::RONDE_1 => 'Ronde 1 (Kandidat #1)',
            self::RONDE_2 => 'Ronde 2 (Kandidat #2)',
            self::RONDE_3 => 'Ronde 3 (Kandidat #3)',
            self::RONDE_EXTRA => 'Ronde Extra / Gel. 4 (FIFO)',
            self::RONDE_DITUTUP => 'Ronde Ditutup',
            default => 'Belum Dijadwalkan',
        };
    }

    /**
     * Scope hanya ruang TA yang sedang dibuka (memiliki enrollment key).
     */
    public function scopeBuka(Builder $query): Builder
    {
        return $query->whereNotNull('enroll_key')
            ->where('status', self::STATUS_BUKA);
    }

    /**
     * Scope ruang TA berdasarkan program studi FITE.
     */
    public function scopeForProdi(Builder $query, string $prodi): Builder
    {
        return $query->where('prodi', $prodi);
    }

    /**
     * Cek apakah ruang TA kompatibel dengan prodi mahasiswa (null = legacy/lintas prodi).
     */
    public function isCompatibleWithProdi(?string $prodi): bool
    {
        if ($this->prodi === null) {
            return true;
        }

        return $prodi !== null && $this->prodi === $prodi;
    }

    public function prodiShortLabel(): string
    {
        return match ($this->prodi) {
            'S1 Sistem Informasi' => 'SI',
            'S1 Informatika' => 'IF',
            'S1 Teknik Elektro' => 'TE',
            default => (string) ($this->prodi ?? 'FITE'),
        };
    }

    /**
     * Scope urutan tahun ajaran terbaru ke terlama.
     */
    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByDesc('tahun_ajaran')
            ->orderByDesc('id');
    }

    public function isBuka(): bool
    {
        return $this->enroll_key !== null
            && $this->status === self::STATUS_BUKA;
    }

    public function isTutup(): bool
    {
        return ! $this->isBuka();
    }

    /**
     * Menentukan apakah user berwenang mengelola (mengubah/menghapus) ruang TA ini.
     * - Fail-closed: jika created_by null, tidak ada yang bisa mengedit.
     * - Isolasi prodi ketat: Koordinator dari prodi lain dilarang mengelola ruang ini.
     * - Arsip lama (status tutup): tetap hormati created_by agar terkunci read-only.
     * - Ruang aktif (status buka): Koordinator aktif pada prodi yang sama berwenang mengelola
     *   agar pergantian Koordinator dalam prodi yang sama tetap lancar.
     */
    public function isManagedBy(?User $user): bool
    {
        if ($user === null || ! $user->isKoordinator()) {
            return false;
        }

        if ($this->created_by === null) {
            return false;
        }

        $userProdi = $user->dosenProfile?->prodi;

        if ($this->prodi !== null && $userProdi !== null && $this->prodi !== $userProdi) {
            return false;
        }

        if ($this->isTutup()) {
            return (int) $this->created_by === (int) $user->id;
        }

        if ($this->prodi !== null && $userProdi !== null) {
            return $this->prodi === $userProdi;
        }

        return (int) $this->created_by === (int) $user->id;
    }

    /**
     * Pesan standar akses hanya-lihat saat ruang TA dikelola Koordinator periode/prodi lain.
     */
    public function readOnlyMessage(): string
    {
        $managerName = $this->creator?->name ?? 'Koordinator TA periode lain';
        $prodiNote = $this->prodi ? " ({$this->prodi})" : '';

        return "Anda hanya memiliki akses lihat (read-only) karena ruang TA{$prodiNote} ini dikelola oleh {$managerName}.";
    }

    public function statusLabel(): string
    {
        return $this->isBuka() ? 'Dibuka' : 'Ditutup';
    }

    public function statusBadgeClass(): string
    {
        return $this->isBuka()
            ? 'bg-success-subtle text-success border border-success-subtle'
            : 'bg-secondary-subtle text-secondary border border-secondary-subtle';
    }

    /**
     * Akses metadata badge status Bootstrap 5 untuk konsistensi view.
     *
     * @return array{label: string, class: string, icon: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        if ($this->isBuka()) {
            return [
                'label' => 'Dibuka',
                'class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'bi-unlock-fill',
            ];
        }

        return [
            'label' => 'Periode Lalu / Ditutup',
            'class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'icon' => 'bi-archive',
        ];
    }

    /**
     * Alias baca nama_batch -> nama untuk kompatibilitas lintas modul.
     */
    public function getNamaBatchAttribute(): string
    {
        return (string) $this->nama;
    }

    /**
     * Menghasilkan enroll key unik berformat TA<YY1><YY2>-XXXX
     * tanpa karakter ambigu (0, O, 1, I).
     */
    public static function generateEnrollKey(?string $tahunAjaran = null): string
    {
        $yearCode = now()->format('y').now()->addYear()->format('y');

        if (
            $tahunAjaran
            && preg_match('/\b\d{2}(\d{2})\s*[\/\-]\s*\d{2}(\d{2})\b/', $tahunAjaran, $matches)
        ) {
            $yearCode = $matches[1].$matches[2];
        }

        $prefix = "TA{$yearCode}-";
        $pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $poolMax = strlen($pool) - 1;
        $attempts = 0;

        do {
            $length = $attempts >= 20 ? 6 : 4;
            $suffix = '';

            for ($i = 0; $i < $length; $i++) {
                $suffix .= $pool[random_int(0, $poolMax)];
            }

            $candidate = $prefix.$suffix;
            $attempts++;
        } while (static::where('enroll_key', $candidate)->exists());

        return $candidate;
    }
}
