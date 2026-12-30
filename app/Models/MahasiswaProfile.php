<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class MahasiswaProfile extends Model
{
    use HasFactory;

    public const NIM_PRODI_MAP = [
        '11S' => 'S1 Informatika',
        '12S' => 'S1 Sistem Informasi',
        '13S' => 'S1 Teknik Elektro',
    ];

    public const MIN_TINGKAT_TA = 4;

    protected $table = 'mahasiswa_profiles';

    protected $fillable = [
        'user_id',
        'nim',
        'prodi',
        'angkatan',
        'is_ta',
    ];

    protected function casts(): array
    {
        return [
            'is_ta' => 'boolean',
            'angkatan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $profile): void {
            if (! empty($profile->nim)) {
                $profile->nim = strtoupper(trim((string) $profile->nim));
            }

            $parsed = self::parseNim($profile->nim);
            if ($parsed === null) {
                return;
            }

            $profile->angkatan = $parsed['angkatan'];

            if (blank($profile->prodi)) {
                $profile->prodi = $parsed['prodi'];
            }

            $tingkat = self::resolveTingkatFromAngkatan(
                $parsed['angkatan'],
                self::resolveAcademicStartYear($profile->prodi ?: $parsed['prodi'])
            );

            if ($tingkat !== null && $tingkat < self::MIN_TINGKAT_TA) {
                $profile->is_ta = false;
            } elseif ($tingkat !== null && $tingkat >= self::MIN_TINGKAT_TA && $profile->is_ta === null) {
                $profile->is_ta = true;
            }
        });
    }

    /**
     * Parse format NIM FITE IT Del ({11|12|13}S{YY}{NNN}).
     *
     * @return array{prefix: string, prodi: string, angkatan: int, nomor_urut: string}|null
     */
    public static function parseNim(?string $nim): ?array
    {
        $normalized = strtoupper(trim((string) $nim));
        if (! preg_match('/^(11S|12S|13S)(\d{2})(\d{3})$/', $normalized, $matches)) {
            return null;
        }

        $prefix = $matches[1];

        return [
            'prefix' => $prefix,
            'prodi' => self::NIM_PRODI_MAP[$prefix],
            'angkatan' => 2000 + (int) $matches[2],
            'nomor_urut' => $matches[3],
        ];
    }

    public static function parseProdiFromNim(?string $nim): ?string
    {
        return self::parseNim($nim)['prodi'] ?? null;
    }

    public static function parseAngkatanFromNim(?string $nim): ?int
    {
        return self::parseNim($nim)['angkatan'] ?? null;
    }

    public static function resolveAcademicStartYear(?string $prodi = null): int
    {
        try {
            $batch = null;

            if (! blank($prodi)) {
                $batch = BatchTa::buka()
                    ->where('prodi', $prodi)
                    ->orderByDesc('tahun_ajaran')
                    ->orderByDesc('id')
                    ->first();
            }

            if (! $batch) {
                $batch = BatchTa::buka()
                    ->orderByDesc('tahun_ajaran')
                    ->orderByDesc('id')
                    ->first();
            }

            if (! $batch) {
                $batch = BatchTa::query()
                    ->orderByDesc('tahun_ajaran')
                    ->orderByDesc('id')
                    ->first();
            }

            if ($batch && preg_match('/^(\d{4})/', (string) $batch->tahun_ajaran, $matches)) {
                return (int) $matches[1];
            }
        } catch (\Throwable) {
            // Fallback ke tahun akademik berjalan jika tabel batch_ta belum tersedia.
        }

        return now()->month >= 8 ? now()->year : now()->year - 1;
    }

    public static function resolveTingkatFromAngkatan(?int $angkatan, ?int $academicStartYear = null): ?int
    {
        if ($angkatan === null) {
            return null;
        }

        $startYear = $academicStartYear ?? self::resolveAcademicStartYear();
        $raw = $startYear - $angkatan + 1;

        return max(1, min(4, $raw));
    }

    public static function parseTingkatFromNim(?string $nim, ?int $academicStartYear = null): ?int
    {
        $parsed = self::parseNim($nim);
        if ($parsed === null) {
            return null;
        }

        $startYear = $academicStartYear ?? self::resolveAcademicStartYear($parsed['prodi']);

        return self::resolveTingkatFromAngkatan($parsed['angkatan'], $startYear);
    }

    public function resolvedAngkatan(): ?int
    {
        return self::parseAngkatanFromNim($this->nim) ?? ($this->angkatan ? (int) $this->angkatan : null);
    }

    public function resolvedProdi(): ?string
    {
        return self::parseProdiFromNim($this->nim) ?? $this->prodi;
    }

    public function tingkat(?int $academicStartYear = null): ?int
    {
        $angkatan = $this->resolvedAngkatan();
        if ($angkatan === null) {
            return null;
        }

        $startYear = $academicStartYear ?? self::resolveAcademicStartYear($this->resolvedProdi());

        return self::resolveTingkatFromAngkatan($angkatan, $startYear);
    }

    public function tingkatLabel(?int $academicStartYear = null): ?string
    {
        $tingkat = $this->tingkat($academicStartYear);

        return $tingkat !== null ? 'Tingkat '.$tingkat : null;
    }

    public function isEligibleTa(?int $academicStartYear = null): bool
    {
        if (! $this->is_ta) {
            return false;
        }

        $tingkat = $this->tingkat($academicStartYear);
        if ($tingkat !== null) {
            return $tingkat >= self::MIN_TINGKAT_TA;
        }

        return (bool) $this->is_ta;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function batchEnrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class, 'mahasiswa_id');
    }

    public function batchTa(): BelongsToMany
    {
        return $this->belongsToMany(
            BatchTa::class,
            'batch_enrollments',
            'mahasiswa_id',
            'batch_ta_id'
        )->withPivot('enrolled_at')->withTimestamps();
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(ProposalTa::class, 'mahasiswa_id');
    }

    /**
     * Relasi ke keanggotaan kelompok Tugas Akhir (pivot).
     * Mulai Batch 2 satu mahasiswa dapat punya lebih dari satu baris (satu per attempt).
     */
    public function anggotaTugasAkhir(): HasOne
    {
        return $this->hasOne(AnggotaTugasAkhir::class, 'mahasiswa_id')->latestOfMany();
    }

    /**
     * Alias relasi keanggotaan kelompok
     */
    public function keanggotaan(): HasOne
    {
        return $this->hasOne(AnggotaTugasAkhir::class, 'mahasiswa_id')->latestOfMany();
    }

    /**
     * Relasi ke TugasAkhir melalui tabel pivot anggota_tugas_akhir
     */
    public function tugasAkhirKelompok(): BelongsToMany
    {
        return $this->belongsToMany(
            TugasAkhir::class,
            'anggota_tugas_akhir',
            'mahasiswa_id',
            'tugas_akhir_id'
        )->withTimestamps();
    }

    /**
     * Relasi langsung legacy berdasarkan kolom mahasiswa_id di tabel tugas_akhir.
     * Hanya TA aktif dengan attempt tertinggi.
     */
    public function tugasAkhirDirect(): HasOne
    {
        return $this->hasOne(TugasAkhir::class, 'mahasiswa_id')
            ->aktif()
            ->orderByDesc('attempt')
            ->orderByDesc('id');
    }

    /**
     * Relasi tugas akhir mahasiswa melalui tabel pivot anggota_tugas_akhir.
     * Hanya TA aktif dengan attempt tertinggi.
     */
    public function tugasAkhir(): HasOneThrough
    {
        return $this->hasOneThrough(
            TugasAkhir::class,
            AnggotaTugasAkhir::class,
            'mahasiswa_id',
            'id',
            'id',
            'tugas_akhir_id'
        )->aktif()
            ->orderByDesc('tugas_akhir.attempt')
            ->orderByDesc('tugas_akhir.id');
    }

    /**
     * Scope mahasiswa yang eligible untuk dimasukkan ke kelompok TA
     * (is_ta = true dan belum menjadi anggota TA yang masih aktif).
     * Mahasiswa yang TA-nya 'gagal_batch_1' boleh dipilih lagi untuk Batch 2.
     */
    public function scopeEligibleAnggotaTa($query, ?string $prodi = null)
    {
        $q = $query->where('is_ta', true)
            ->whereDoesntHave('anggotaTugasAkhir', function ($a) {
                $a->whereHas('tugasAkhir', fn ($t) => $t->aktif());
            });

        if ($prodi) {
            $q->where('prodi', $prodi);
        }

        return $q;
    }
}
