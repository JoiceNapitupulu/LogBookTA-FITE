<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TugasAkhirResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_ta' => $this->kode_ta,
            'batch_ta_id' => $this->batch_ta_id,
            'proposal_ta_id' => $this->proposal_ta_id,
            'previous_tugas_akhir_id' => $this->previous_tugas_akhir_id,
            'judul' => $this->judul,
            'abstrak' => $this->abstrak,
            'prodi' => $this->prodi,
            'tahun_ajaran' => $this->tahun_ajaran,
            'status' => $this->status,
            'fase' => $this->fase,
            'attempt' => (int) $this->attempt,
            'is_lulus_final' => $this->isLulusFinal(),
            'is_perpustakaan_clear' => (bool) $this->is_perpustakaan_clear,
            'perpustakaan_clear_at' => $this->perpustakaan_clear_at?->toIso8601String(),
            'catatan_perpustakaan' => $this->catatan_perpustakaan,
            'ketua' => $this->whenLoaded('mahasiswa', fn () => $this->mahasiswa ? [
                'id' => $this->mahasiswa->id,
                'nim' => $this->mahasiswa->nim,
                'name' => $this->mahasiswa->user?->name,
                'prodi' => $this->mahasiswa->prodi,
            ] : null),
            'anggota' => $this->whenLoaded('anggota', fn () => $this->anggota->map(fn ($m) => [
                'id' => $m->id,
                'nim' => $m->nim,
                'name' => $m->user?->name,
                'prodi' => $m->prodi,
            ])->values()),
            'pembimbing_1' => $this->whenLoaded('pembimbing1', fn () => $this->pembimbing1 ? [
                'dosen_id' => $this->pembimbing1->id,
                'name' => $this->pembimbing1->user?->name,
                'kode_dosen' => $this->pembimbing1->kode_dosen,
                'prodi' => $this->pembimbing1->prodi,
            ] : null),
            'pembimbing_2' => $this->whenLoaded('pembimbing2', fn () => $this->pembimbing2 ? [
                'dosen_id' => $this->pembimbing2->id,
                'name' => $this->pembimbing2->user?->name,
                'kode_dosen' => $this->pembimbing2->kode_dosen,
                'prodi' => $this->pembimbing2->prodi,
            ] : null),
            'batch_ta' => $this->whenLoaded('batchTa', fn () => $this->batchTa ? [
                'id' => $this->batchTa->id,
                'nama' => $this->batchTa->nama,
                'tahun_ajaran' => $this->batchTa->tahun_ajaran,
                'prodi' => $this->batchTa->prodi,
            ] : null),
            'counts' => [
                'logbooks' => $this->when(isset($this->logbooks_count), $this->logbooks_count),
                'ujian' => $this->when(isset($this->ujian_ta_count), $this->ujian_ta_count),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
