<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TugasAkhirChangeRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tugas_akhir_id' => $this->tugas_akhir_id,
            'jenis_perubahan' => $this->jenis_perubahan,
            'judul_lama' => $this->judul_lama,
            'judul_baru' => $this->judul_baru,
            'alasan' => $this->alasan,
            'status' => $this->status,
            'diputuskan_at' => $this->diputuskan_at?->toIso8601String(),
            'tugas_akhir' => $this->whenLoaded('tugasAkhir', fn () => $this->tugasAkhir ? [
                'id' => $this->tugasAkhir->id,
                'kode_ta' => $this->tugasAkhir->kode_ta,
                'judul' => $this->tugasAkhir->judul,
                'prodi' => $this->tugasAkhir->prodi,
            ] : null),
            'koordinator' => $this->whenLoaded('koordinator', fn () => $this->koordinator ? [
                'id' => $this->koordinator->id,
                'name' => $this->koordinator->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
