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
        'is_hasil_terkunci',
        'nilai_angka',
        'nilai_huruf',
        'status_revisi',
        'acc_revisi_penguji_1',
        'acc_revisi_penguji_2',
        'acc_revisi_pembimbing',
        'tingkat_revisi',
        'catatan_revisi_penguji',
        'catatan_revisi_penguji_1',
        'catatan_revisi_penguji_2',
        'catatan_revisi_pembimbing',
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
            'is_hasil_terkunci' => 'boolean',
            'nilai_angka' => 'float',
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
        return $this->allSupervisorsApproved()
            && $this->status_dokumen !== 'berkas_kurang';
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

    /**
     * Persetujuan revisi pasca-ujian wajib dari seluruh pihak yang ada:
     * Penguji 1 + Penguji 2 + Pembimbing.
     */
    public function allRevisionPartiesApproved(): bool
    {
        if ($this->dosen_penguji_1_id && $this->acc_revisi_penguji_1 !== 'disetujui') {
            return false;
        }

        if ($this->dosen_penguji_2_id && $this->acc_revisi_penguji_2 !== 'disetujui') {
            return false;
        }

        $ta = $this->tugasAkhir;
        $hasSupervisor = $ta && ($ta->dosen_pembimbing_1_id || $ta->dosen_pembimbing_2_id);
        if ($hasSupervisor && $this->acc_revisi_pembimbing !== 'disetujui') {
            return false;
        }

        return true;
    }

    public function hasRevisionRejectedByAnyParty(): bool
    {
        return in_array('perlu_perbaikan', [
            $this->acc_revisi_penguji_1,
            $this->acc_revisi_penguji_2,
            $this->acc_revisi_pembimbing,
        ], true);
    }

    public static function convertNilaiHuruf(float $nilai): string
    {
        return match (true) {
            $nilai >= 80 => 'A',
            $nilai >= 73 => 'AB',
            $nilai >= 65 => 'B',
            $nilai >= 57 => 'BC',
            $nilai >= 50 => 'C',
            $nilai >= 40 => 'D',
            default => 'E',
        };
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
     * Memeriksa apakah dosen pembimbing tertentu masih dapat memberikan keputusan
     * Persetujuan Form Siap Maju pada ujian ini.
     */
    public function canBeApprovedBySupervisor(?int $dosenProfileId): bool
    {
        if (! $dosenProfileId || ! $this->tugasAkhir) {
            return false;
        }

        if ($this->is_hasil_terkunci || in_array($this->status_ujian, ['terjadwal', 'lulus', 'tidak_lulus', 'revisi'], true)) {
            return false;
        }

        if ($this->status_persetujuan_pembimbing !== 'menunggu_verifikasi') {
            return false;
        }

        $p1Id = (int) ($this->tugasAkhir->dosen_pembimbing_1_id ?? 0);
        $p2Id = (int) ($this->tugasAkhir->dosen_pembimbing_2_id ?? 0);
        $isP1 = $p1Id > 0 && $p1Id === $dosenProfileId;
        $isP2 = $p2Id > 0 && $p2Id === $dosenProfileId;

        if (! $isP1 && ! $isP2) {
            return false;
        }

        if ($p1Id > 0 && $p2Id > 0) {
            $myStatus = $isP1 ? $this->persetujuan_pembimbing_1 : $this->persetujuan_pembimbing_2;

            return $myStatus === null || $myStatus === 'menunggu_verifikasi';
        }

        return true;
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
     * Scope untuk antrean penetapan jadwal BAAK (izin pembimbing & 2 penguji tetap sudah ditetapkan Koordinator TA)
     */
    public function scopeSiapJadwal($query)
    {
        return $query->where('status_persetujuan_pembimbing', 'diizinkan')
            ->whereNotNull('dosen_penguji_1_id')
            ->whereNotNull('dosen_penguji_2_id')
            ->whereNull('ruangan');
    }
}
