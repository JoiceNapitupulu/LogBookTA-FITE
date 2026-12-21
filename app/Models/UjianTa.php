<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianTa extends Model
{
    use HasFactory;

    public const JENIS_UJIAN_SEMINAR_PROPOSAL = 'seminar_proposal';

    public const JENIS_UJIAN_TA_1 = 'seminar_ta_1';

    public const JENIS_UJIAN_SEMHAS = 'seminar_hasil';

    public const JENIS_UJIAN_SIDANG_AKHIR = 'seminar_skripsi';

    public const DOKUMEN_PROPOSAL_FORMAL = 'proposal_formal';

    protected $table = 'ujian_ta';

    protected $fillable = [
        'tugas_akhir_id',
        'jenis_ujian',
        'file_persyaratan',
        'link_artefak',
        'file_bukti_plagiarisme',
        'file_persetujuan_naskah',
        'status_dokumen',
        'status_persetujuan_pembimbing',
        'persetujuan_pembimbing_1',
        'persetujuan_pembimbing_2',
        'catatan_persetujuan_pembimbing',
        'batch_pengajuan',
        'pengajuan_ulang_setelah',
        'verified_by_ta_id',
        'catatan_verifikasi_ta',
        'tanggal_ujian',
        'dosen_penguji_1_id',
        'dosen_penguji_2_id',
        'jam_mulai',
        'jam_selesai',
        'ruangan',
        'link_zoom',
        'status_ujian',
        'status_revisi',
        'tingkat_revisi',
        'catatan_revisi_penguji',
        'file_revisi_mahasiswa',
        'link_revisi_mahasiswa',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_ujian' => 'date',
            'batch_pengajuan' => 'integer',
            'pengajuan_ulang_setelah' => 'datetime',
            'dosen_penguji_1_id' => 'integer',
            'dosen_penguji_2_id' => 'integer',
        ];
    }

    public function getJenisDokumenAttribute(): ?string
    {
        return $this->jenis_ujian === self::JENIS_UJIAN_SEMINAR_PROPOSAL
            ? self::DOKUMEN_PROPOSAL_FORMAL
            : null;
    }

    public function isReadyForScheduling(): bool
    {
        return $this->status_dokumen === 'berkas_lengkap'
            && $this->allSupervisorsApproved();
    }

    public function allSupervisorsApproved(): bool
    {
        $ta = $this->tugasAkhir;
        if (! $ta) {
            return false;
        }

        $supervisors = array_values(array_filter([
            $ta->dosen_pembimbing_1_id,
            $ta->dosen_pembimbing_2_id,
        ]));

        if (count($supervisors) < 2) {
            return $this->status_persetujuan_pembimbing === 'diizinkan';
        }

        return $this->persetujuan_pembimbing_1 === 'diizinkan'
            && $this->persetujuan_pembimbing_2 === 'diizinkan'
            && $this->status_persetujuan_pembimbing === 'diizinkan';
    }

    public function hasPassedFormalStage(): bool
    {
        return $this->status_ujian === 'lulus' && $this->isReadyForScheduling();
    }

    public function tugasAkhir(): BelongsTo
    {
        return $this->belongsTo(TugasAkhir::class, 'tugas_akhir_id');
    }

    public function verifiedByTa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_ta_id');
    }

    public function verifiedByKoordinator(): BelongsTo
    {
        return $this->verifiedByTa();
    }

    public function getHasilUjianLabelAttribute(): string
    {
        return match ($this->status_ujian) {
            'lulus' => $this->status_revisi === 'revisi_disetujui'
                ? 'Lulus (Revisi Disetujui)'
                : 'Lulus Tanpa Perbaikan',
            'revisi' => match ($this->tingkat_revisi) {
                'mayor' => 'Lulus Perbaikan Mayor',
                'minor' => 'Lulus Perbaikan Minor',
                default => 'Lulus dengan Revisi',
            },
            'tidak_lulus' => 'Tidak Lulus',
            default => ucfirst(str_replace('_', ' ', (string) $this->status_ujian)),
        };
    }

    public function getJenisUjianLabelAttribute(): string
    {
        return match ($this->jenis_ujian) {
            self::JENIS_UJIAN_SEMINAR_PROPOSAL => 'Seminar Proposal',
            self::JENIS_UJIAN_TA_1 => 'Seminar TA 1',
            self::JENIS_UJIAN_SEMHAS => 'Seminar Hasil',
            self::JENIS_UJIAN_SIDANG_AKHIR => 'Seminar Tugas Akhir / Skripsi',
            default => str_replace('_', ' ', (string) $this->jenis_ujian),
        };
    }

    public function penguji1(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_penguji_1_id');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_penguji_2_id');
    }

    public function dosenPenguji1(): BelongsTo
    {
        return $this->penguji1();
    }

    public function dosenPenguji2(): BelongsTo
    {
        return $this->penguji2();
    }

    /**
     * Scope untuk antrean verifikasi berkas Teaching Assistant
     */
    public function scopeMenungguVerifikasi($query)
    {
        return $query->where('status_dokumen', 'menunggu_verifikasi');
    }

    /**
     * Scope untuk antrean plotting fasilitas dan ruangan BAAK
     */
    public function scopeMenungguFasilitas($query)
    {
        return $query->where('status_persetujuan_pembimbing', 'diizinkan')
            ->whereNotNull('tanggal_ujian')
            ->whereNull('ruangan');
    }

    /**
     * Scope untuk antrean penetapan jadwal BAAK (berkas lengkap, izin pembimbing, & 2 penguji sudah ditetapkan Koordinator TA)
     */
    public function scopeSiapJadwal($query)
    {
        return $query->where('status_dokumen', 'berkas_lengkap')
            ->where('status_persetujuan_pembimbing', 'diizinkan')
            ->whereNotNull('dosen_penguji_1_id')
            ->whereNotNull('dosen_penguji_2_id')
            ->whereNull('tanggal_ujian');
    }
}
