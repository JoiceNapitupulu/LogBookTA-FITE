<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArsipTugasAkhirResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tugas_akhir_id' => $this->tugas_akhir_id,
            'judul' => $this->judul,
            'penulis' => $this->penulis,
            'nim' => $this->nim,
            'prodi' => $this->prodi,
            'tahun_lulus' => (int) $this->tahun_lulus,
            'nama_dospem_1' => $this->nama_dospem_1,
            'nama_dospem_2' => $this->nama_dospem_2,
            'abstrak' => $this->abstrak,
            'perpustakaan_clear_at' => $this->perpustakaan_clear_at?->toIso8601String(),
            'download_url' => $this->file_dokumen
                ? url("/api/v1/archives/{$this->id}/download")
                : null,
            'uploaded_by' => $this->whenLoaded('uploadedBy', fn () => $this->uploadedBy ? [
                'id' => $this->uploadedBy->id,
                'name' => $this->uploadedBy->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
