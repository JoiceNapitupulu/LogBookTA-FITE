<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProposalTa extends Model
{
    use HasFactory;

    public const DOKUMEN_PROPOSAL_TOPIK = 'proposal_topik';

    public const SUMBER_DOSEN = 'dosen';

    public const SUMBER_MANDIRI = 'mandiri';

    public const SUMBER_RONDE_EXTRA = 'ronde_extra';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_TAHAP1_DIREVIEW = 'tahap1_direview';

    public const STATUS_AKTIF = [
        self::STATUS_DIAJUKAN,
        self::STATUS_TAHAP1_DIREVIEW,
        self::STATUS_DITERIMA,
        'lolos',
    ];

    protected $table = 'proposal_ta';

    protected $fillable = [
        'batch_ta_id',
        'topik_ta_id',
        'sumber_topik',
        'mahasiswa_id',
        'judul_proposal',
        'ringkasan',
        'file_proposal',
        'link_ecourse',
        'status',
        'catatan_dosen',
        'tanggal_keputusan',
        'attempt',
        'reviewed_by',
        'catatan_review',
    ];

    protected $casts = [
        'batch_ta_id' => 'integer',
        'attempt' => 'integer',
        'tanggal_keputusan' => 'datetime',
    ];

    public function getJenisDokumenAttribute(): string
    {
        return self::DOKUMEN_PROPOSAL_TOPIK;
    }

    /**
     * Batch TA tempat proposal diajukan.
     */
    public function batchTa(): BelongsTo
    {
        return $this->belongsTo(BatchTa::class, 'batch_ta_id');
    }

    /**
     * Topik yang dipilih mahasiswa.
     */
    public function topik(): BelongsTo
    {
        return $this->belongsTo(TopikTa::class, 'topik_ta_id');
    }

    /**
     * Mahasiswa yang mengajukan proposal.
     */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(MahasiswaProfile::class, 'mahasiswa_id');
    }

    /**
     * Dosen yang melakukan review.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'reviewed_by');
    }

    /**
     * Anggota mahasiswa dalam proposal.
     */
    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(
            MahasiswaProfile::class,
            'anggota_proposal_ta',
            'proposal_ta_id',
            'mahasiswa_id'
        )->withPivot('peran')->withTimestamps();
    }

    /**
     * Daftar 3 kandidat dosen pembimbing berurutan (1..3) untuk mekanisme ronde.
     */
    public function kandidatDosen(): HasMany
    {
        return $this->hasMany(ProposalKandidatDosen::class, 'proposal_ta_id')
            ->orderBy('urutan');
    }

    public function isTopikMandiri(): bool
    {
        return $this->sumber_topik === self::SUMBER_MANDIRI || $this->topik_ta_id === null;
    }

    public function isRondeExtra(): bool
    {
        return $this->sumber_topik === self::SUMBER_RONDE_EXTRA;
    }

    public function kandidatUntukUrutan(int $urutan): ?ProposalKandidatDosen
    {
        if ($this->relationLoaded('kandidatDosen')) {
            return $this->kandidatDosen->firstWhere('urutan', $urutan);
        }

        return $this->kandidatDosen()->where('urutan', $urutan)->first();
    }

    public function kandidatUntukDosen(int $dosenId): ?ProposalKandidatDosen
    {
        if ($this->relationLoaded('kandidatDosen')) {
            return $this->kandidatDosen->firstWhere('dosen_id', $dosenId);
        }

        return $this->kandidatDosen()->where('dosen_id', $dosenId)->first();
    }

    /**
     * Scope proposal yang masih aktif (diajukan, direview, atau diterima/lolos).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', self::STATUS_AKTIF);
    }

    /**
     * Scope proposal yang melibatkan mahasiswa tertentu (sebagai ketua maupun anggota).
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
     * Scope proposal yang diajukan.
     */
    public function scopeDiajukan(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIAJUKAN);
    }

    /**
     * Scope proposal yang diterima.
     * Mendukung status baru dan legacy.
     */
    public function scopeDiterima(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_DITERIMA,
            'lolos',
        ]);
    }

    /**
     * Scope proposal yang ditolak.
     * Mendukung status baru dan legacy.
     */
    public function scopeDitolak(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_DITOLAK,
            'tidak_lolos',
        ]);
    }

    /**
     * Alias scope lama agar kompatibel dengan modul sebelumnya.
     */
    public function scopeLolos(Builder $query): Builder
    {
        return $query->diterima();
    }

    /**
     * Alias scope lama agar kompatibel dengan modul sebelumnya.
     */
    public function scopeTidakLolos(Builder $query): Builder
    {
        return $query->ditolak();
    }

    /**
     * Memeriksa apakah proposal diterima.
     */
    public function isDiterima(): bool
    {
        return in_array($this->status, [
            self::STATUS_DITERIMA,
            'lolos',
        ], true);
    }

    /**
     * Memeriksa apakah proposal ditolak.
     */
    public function isDitolak(): bool
    {
        return in_array($this->status, [
            self::STATUS_DITOLAK,
            'tidak_lolos',
        ], true);
    }

    /**
     * Alias method lama agar kompatibel dengan modul sebelumnya.
     */
    public function isLolos(): bool
    {
        return $this->isDiterima();
    }

    /**
     * Alias method lama agar kompatibel dengan modul sebelumnya.
     */
    public function isTidakLolos(): bool
    {
        return $this->isDitolak();
    }

    /**
     * Memeriksa apakah proposal sedang diajukan.
     */
    public function isDiajukan(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    /**
     * Memeriksa apakah proposal sedang direview tahap 1.
     */
    public function isTahap1Direview(): bool
    {
        return $this->status === self::STATUS_TAHAP1_DIREVIEW;
    }

    /**
     * Informasi badge status proposal.
     */
    public function getStatusBadgeAttribute(): array
    {
        if ($this->isDiterima()) {
            return [
                'label' => 'Proposal Diterima',
                'class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'bi-check-circle-fill',
            ];
        }

        if ($this->isDitolak()) {
            return [
                'label' => 'Proposal Ditolak',
                'class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'bi-x-circle-fill',
            ];
        }

        if ($this->isTahap1Direview()) {
            return [
                'label' => 'Tahap 1 Direview',
                'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'icon' => 'bi-journal-check',
            ];
        }

        return [
            'label' => 'Menunggu Review Dosen',
            'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'icon' => 'bi-clock-history',
        ];
    }
}
