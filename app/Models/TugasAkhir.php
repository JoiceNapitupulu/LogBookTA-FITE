<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TugasAkhir extends Model
{
    use HasFactory;

    protected $table = 'tugas_akhir';

    protected $fillable = [
        'batch_ta_id',
        'proposal_ta_id',
        'mahasiswa_id',
        'dosen_pembimbing_1_id',
        'dosen_pembimbing_2_id',
        'judul',
        'abstrak',
        'prodi',
        'tahun_ajaran',
        'status',
        'attempt',
        'fase',
        'batch_restart_at',
        'batch_restart_catatan',
    ];

    protected function casts(): array
    {
        return [
            'batch_restart_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class, 'mahasiswa_id');
    }

    public function batchTa(): BelongsTo
    {
        return $this->belongsTo(BatchTa::class, 'batch_ta_id');
    }

    public function proposalTa(): BelongsTo
    {
        return $this->belongsTo(ProposalTa::class, 'proposal_ta_id');
    }

    /**
     * Relasi ke baris data keanggotaan kelompok Tugas Akhir.
     */
    public function anggotaKelompok(): HasMany
    {
        return $this->hasMany(AnggotaTugasAkhir::class, 'tugas_akhir_id');
    }

    /**
     * Relasi ke seluruh mahasiswa anggota kelompok Tugas Akhir (1 - 3 mahasiswa).
     */
    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(
            MahasiswaProfile::class,
            'anggota_tugas_akhir',
            'tugas_akhir_id',
            'mahasiswa_id'
        )->withTimestamps();
    }

    /**
     * Hitung total anggota yang tergabung dalam Tugas Akhir ini (1 - 3 mahasiswa).
     */
    public function jumlahAnggota(): int
    {
        if ($this->relationLoaded('anggota')) {
            return $this->anggota->count();
        }

        return $this->anggota()->count();
    }

    /**
     * Cek apakah kelompok Tugas Akhir ini masih dapat menambah anggota (maksimal 3).
     */
    public function canAddAnggota(): bool
    {
        return $this->jumlahAnggota() < 3;
    }

    /**
     * Cek apakah mahasiswa tertentu merupakan anggota dari Tugas Akhir ini.
     *
     * @param int|string|\App\Models\MahasiswaProfile|\App\Models\User|null $mahasiswaId
     */
    public function isAnggota($mahasiswaId): bool
    {
        if (! $mahasiswaId) {
            return false;
        }

        if ($mahasiswaId instanceof User) {
            $mahasiswaId = $mahasiswaId->mahasiswaProfile?->id;
            if (! $mahasiswaId) {
                return false;
            }
        } elseif ($mahasiswaId instanceof MahasiswaProfile) {
            $mahasiswaId = $mahasiswaId->id;
        }

        if ($this->relationLoaded('anggota')) {
            return $this->anggota->contains('id', $mahasiswaId);
        }

        return $this->anggota()->where('mahasiswa_id', $mahasiswaId)->exists();
    }

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_pembimbing_1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_pembimbing_2_id');
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class, 'tugas_akhir_id');
    }

    public function janjiBimbingan(): HasMany
    {
        return $this->hasMany(JanjiBimbingan::class, 'tugas_akhir_id');
    }

    public function ujianTa(): HasMany
    {
        return $this->hasMany(UjianTa::class, 'tugas_akhir_id');
    }

    public function ujianSidangAkhir(): HasOne
    {
        return $this->hasOne(UjianTa::class, 'tugas_akhir_id')
            ->where('jenis_ujian', UjianTa::JENIS_UJIAN_SIDANG_AKHIR)
            ->latestOfMany();
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(ArsipTugasAkhir::class, 'tugas_akhir_id');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(TugasAkhirChangeRequest::class, 'tugas_akhir_id');
    }

    /**
     * Scope Tugas Akhir milik Ruang TA tertentu, dengan fallback tahun_ajaran untuk data arsip legacy.
     */
    public function scopeForBatch(Builder $query, BatchTa $batchTa): Builder
    {
        return $query->where(function (Builder $q) use ($batchTa) {
            $q->where('batch_ta_id', $batchTa->id)
                ->orWhere(function (Builder $legacy) use ($batchTa) {
                    $legacy->whereNull('batch_ta_id')
                        ->where('tahun_ajaran', $batchTa->tahun_ajaran);
                });
        });
    }

    /**
     * Scope filter prodi FITE.
     */
    public function scopeFite(Builder $query, ?string $prodi = null): Builder
    {
        if ($prodi) {
            return $query->where('prodi', $prodi);
        }

        return $query->whereIn('prodi', ['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro']);
    }

    /**
     * Scope Tugas Akhir yang melibatkan mahasiswa tertentu (sebagai ketua maupun anggota).
     */
    public function scopeMelibatkan(Builder $query, int|iterable $mahasiswaIds): Builder
    {
        $ids = is_iterable($mahasiswaIds) ? $mahasiswaIds : [$mahasiswaIds];

        return $query->where(function ($q) use ($ids) {
            $q->whereIn('mahasiswa_id', $ids)
                ->orWhereHas('anggota', fn ($a) => $a->whereIn('mahasiswa_profiles.id', $ids));
        });
    }

    /**
     * Scope TA yang masih berjalan (bukan yang gagal di Batch 1).
     * Baris dengan fase NULL (data lama) tetap dianggap aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('fase')->orWhere('fase', '!=', 'gagal_batch_1');
        });
    }

    /**
     * Scope TA attempt sebelumnya yang ditolak formal (riwayat audit Batch 1).
     */
    public function scopeGagalBatch1(Builder $query): Builder
    {
        return $query->where('fase', 'gagal_batch_1');
    }

    public function isGagalBatch1(): bool
    {
        return $this->fase === 'gagal_batch_1';
    }
}
