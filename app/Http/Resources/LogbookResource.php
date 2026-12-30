<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogbookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tugas_akhir_id' => $this->tugas_akhir_id,
            'janji_bimbingan_id' => $this->janji_bimbingan_id,
            'dosen_id' => $this->dosen_id,
            'tanggal' => $this->tanggal?->format('Y-m-d'),
            'topik_progres' => $this->displayTopik(),
            'tahap_seminar' => $this->tahap_seminar,
            'bab_progress' => $this->bab_progress,
            'bab_progresses' => $this->bab_progresses ?? [],
            'notula_bimbingan' => $this->displayNotula(),
            'kendala' => $this->kendala,
            'rencana_berikutnya' => $this->rencana_berikutnya,
            'file_dokumen_mhs' => $this->file_dokumen_mhs,
            'catatan_dosen' => $this->catatan_dosen,
            'file_revisi_dosen' => $this->file_revisi_dosen,
            'status_verifikasi' => $this->status_verifikasi,
            'dosen' => $this->whenLoaded('dosen', fn () => $this->dosen ? [
                'dosen_id' => $this->dosen->id,
                'name' => $this->dosen->user?->name,
                'kode_dosen' => $this->dosen->kode_dosen,
            ] : null),
            'verified_by' => $this->whenLoaded('verifiedBy', fn () => $this->verifiedBy ? [
                'dosen_id' => $this->verifiedBy->id,
                'name' => $this->verifiedBy->user?->name,
                'kode_dosen' => $this->verifiedBy->kode_dosen,
            ] : null),
            'tugas_akhir' => $this->whenLoaded('tugasAkhir', fn () => $this->tugasAkhir ? [
                'id' => $this->tugasAkhir->id,
                'kode_ta' => $this->tugasAkhir->kode_ta,
                'judul' => $this->tugasAkhir->judul,
                'anggota' => $this->tugasAkhir->relationLoaded('anggota')
                    ? $this->tugasAkhir->anggota->map(fn ($m) => [
                        'id' => $m->id,
                        'nim' => $m->nim,
                        'name' => $m->user?->name,
                    ])->values()
                    : [],
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
