<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopikTa extends Model
{
    use HasFactory;

    protected $table = 'topik_ta';

    protected $fillable = [
        'batch_ta_id',
        'dosen_id',
        'judul_topik',
        'deskripsi',
        'bidang',
        'prodi',
        'kuota',
        'status',
        'tahap1_selesai',
    ];

    protected $casts = [
        'batch_ta_id' => 'integer',
        'kuota' => 'integer',
        'tahap1_selesai' => 'boolean',
    ];

    /**
     * Batch TA tempat topik dipublikasikan.
     */
    public function batchTa(): BelongsTo
    {
        return $this->belongsTo(BatchTa::class, 'batch_ta_id');
    }

    /**
     * Dosen pemilik topik (kompatibilitas dengan modul lama).
     */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_id');
    }

    /**
     * Daftar calon dosen pembimbing untuk topik ini.
     */
    public function dosens(): BelongsToMany
    {
        return $this->belongsToMany(
            DosenProfile::class,
            'topik_ta_dosen',
            'topik_ta_id',
            'dosen_id'
        )->withPivot('urutan')->orderByPivot('urutan')->withTimestamps();
    }

    /**
     * Daftar proposal yang diajukan mahasiswa untuk topik ini.
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(ProposalTa::class, 'topik_ta_id');
    }

    /**
     * Scope untuk topik yang sudah dipublikasikan oleh Koordinator.
     */
    public function scopeDipublikasikan(Builder $query): Builder
    {
        return $query->where('status', 'dipublikasikan');
    }

    /**
     * Scope untuk topik dalam draft.
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope untuk topik yang sudah ditutup.
     */
    public function scopeDitutup(Builder $query): Builder
    {
        return $query->where('status', 'ditutup');
    }

    public function isDipublikasikan(): bool
    {
        return $this->status === 'dipublikasikan';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isDitutup(): bool
    {
        return $this->status === 'ditutup';
    }

    public function jumlahProposal(): int
    {
        return $this->proposals()->count();
    }

    /**
     * Jumlah proposal yang sudah diterima (status baru 'diterima' dan legacy 'lolos').
     */
    public function jumlahLolos(): int
    {
        return $this->proposals()
            ->whereIn('status', ['diterima', 'lolos'])
            ->count();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->jumlahLolos());
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'dipublikasikan' => [
                'label' => 'Dipublikasikan',
                'class' => 'bg-success-subtle text-success border border-success-subtle',
            ],
            'ditutup' => [
                'label' => 'Ditutup',
                'class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            ],
            default => [
                'label' => 'Draft',
                'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            ],
        };
    }
}
