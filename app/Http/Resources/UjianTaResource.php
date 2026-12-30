<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UjianTaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tugas_akhir_id' => $this->tugas_akhir_id,
            'jenis_ujian' => $this->jenis_ujian,
            'jenis_ujian_label' => $this->jenis_ujian_label,
            'batch_pengajuan' => (int) ($this->batch_pengajuan ?? 1),
            'status_dokumen' => $this->status_dokumen,
            'status_persetujuan_pembimbing' => $this->status_persetujuan_pembimbing,
            'persetujuan_pembimbing_1' => $this->persetujuan_pembimbing_1,
            'persetujuan_pembimbing_2' => $this->persetujuan_pembimbing_2,
            'catatan_persetujuan_pembimbing' => $this->catatan_persetujuan_pembimbing,
            'pengajuan_ulang_setelah' => $this->pengajuan_ulang_setelah?->toIso8601String(),
            'catatan_verifikasi_ta' => $this->catatan_verifikasi_ta,
            'tanggal_ujian' => $this->tanggal_ujian?->format('Y-m-d'),
            'jam_mulai' => $this->jam_mulai ? substr((string) $this->jam_mulai, 0, 5) : null,
            'jam_selesai' => $this->jam_selesai ? substr((string) $this->jam_selesai, 0, 5) : null,
            'ruangan' => $this->ruangan,
            'link_zoom' => $this->link_zoom,
            'link_artefak' => $this->link_artefak,
            'berkas' => [
                'naskah_url' => $this->file_persyaratan ? url("/ujian/{$this->id}/berkas/naskah") : null,
                'plagiarisme_url' => $this->file_bukti_plagiarisme ? url("/ujian/{$this->id}/berkas/plagiarisme") : null,
                'revisi_url' => $this->file_revisi_mahasiswa ? url("/ujian/{$this->id}/berkas/revisi") : null,
            ],
            'status_ujian' => $this->status_ujian,
            'is_hasil_terkunci' => (bool) $this->is_hasil_terkunci,
            'nilai_angka' => $this->nilai_angka,
            'nilai_huruf' => $this->nilai_huruf,
            'status_revisi' => $this->status_revisi,
            'tingkat_revisi' => $this->tingkat_revisi,
            'acc_revisi_penguji_1' => $this->acc_revisi_penguji_1,
            'acc_revisi_penguji_2' => $this->acc_revisi_penguji_2,
            'acc_revisi_pembimbing' => $this->acc_revisi_pembimbing,
            'catatan_revisi_penguji' => $this->catatan_revisi_penguji,
            'link_revisi_mahasiswa' => $this->link_revisi_mahasiswa,
            'penguji_1' => $this->whenLoaded('penguji1', fn () => $this->penguji1 ? [
                'dosen_id' => $this->penguji1->id,
                'name' => $this->penguji1->user?->name,
                'kode_dosen' => $this->penguji1->kode_dosen,
            ] : null),
            'penguji_2' => $this->whenLoaded('penguji2', fn () => $this->penguji2 ? [
                'dosen_id' => $this->penguji2->id,
                'name' => $this->penguji2->user?->name,
                'kode_dosen' => $this->penguji2->kode_dosen,
            ] : null),
            'tugas_akhir' => $this->whenLoaded('tugasAkhir', fn () => $this->tugasAkhir ? [
                'id' => $this->tugasAkhir->id,
                'kode_ta' => $this->tugasAkhir->kode_ta,
                'judul' => $this->tugasAkhir->judul,
                'prodi' => $this->tugasAkhir->prodi,
                'pembimbing_1_id' => $this->tugasAkhir->dosen_pembimbing_1_id,
                'pembimbing_2_id' => $this->tugasAkhir->dosen_pembimbing_2_id,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
