<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Logbook extends Model
{
    use HasFactory;

    public const TAHAP_SEMINAR_OPTIONS = [
        'sempro' => 'Seminar Proposal',
        'ta_1' => 'Seminar TA 1',
        'semhas' => 'Seminar Hasil',
        'sidang_akhir' => 'Sidang Akhir',
    ];

    protected $table = 'logbooks';

    protected $fillable = [
        'tugas_akhir_id',
        'janji_bimbingan_id',
        'dosen_id',
        'tanggal',
        'topik_progres',
        'tahap_seminar',
        'bab_progress',
        'bab_progresses',
        'deskripsi_kegiatan',
        'notula_bimbingan',
        'kendala',
        'rencana_berikutnya',
        'file_dokumen_mhs',
        'catatan_dosen',
        'file_revisi_dosen',
        'status_verifikasi',
        'verified_by_dosen_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'bab_progresses' => 'array',
        ];
    }

    public function tugasAkhir(): BelongsTo
    {
        return $this->belongsTo(TugasAkhir::class, 'tugas_akhir_id');
    }

    public function janjiBimbingan(): BelongsTo
    {
        return $this->belongsTo(JanjiBimbingan::class, 'janji_bimbingan_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'verified_by_dosen_id');
    }

    public function displayTopik(): string
    {
        if (is_string($this->topik_progres) && trim($this->topik_progres) !== '') {
            return trim($this->topik_progres);
        }

        if (is_array($this->bab_progresses) && $this->bab_progresses !== []) {
            return implode(', ', $this->bab_progresses);
        }

        if (is_string($this->bab_progress) && trim($this->bab_progress) !== '') {
            return trim($this->bab_progress);
        }

        return 'Notula Bimbingan';
    }

    public function displayNotula(): string
    {
        if (is_string($this->notula_bimbingan) && trim($this->notula_bimbingan) !== '') {
            return trim($this->notula_bimbingan);
        }

        return (string) ($this->deskripsi_kegiatan ?? '');
    }

    public function tahapLabel(): ?string
    {
        if (! $this->tahap_seminar) {
            return null;
        }

        return self::TAHAP_SEMINAR_OPTIONS[$this->tahap_seminar] ?? null;
    }

    /**
     * Entri boleh diedit/dikirim ulang oleh mahasiswa saat berstatus 'revisi'
     * atau saat masih draf 'pending' yang belum pernah diverifikasi dosen.
     */
    public function canBeEditedByStudent(): bool
    {
        return $this->status_verifikasi === 'revisi'
            || ($this->status_verifikasi === 'pending' && $this->verified_by_dosen_id === null);
    }
}
