<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JanjiBimbinganResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tugas_akhir_id' => $this->tugas_akhir_id,
            'dosen_id' => $this->dosen_id,
            'inisiator' => $this->inisiator,
            'tanggal_waktu' => $this->tanggal_waktu?->toIso8601String(),
            'topik_pembahasan' => $this->topik_pembahasan,
            'metode' => $this->metode,
            'lokasi_atau_link' => $this->lokasi_atau_link,
            'status' => $this->status,
            'alasan_penolakan' => $this->alasan_penolakan,
            'catatan_hasil' => $this->catatan_hasil,
            'dosen' => $this->whenLoaded('dosen', fn () => $this->dosen ? [
                'dosen_id' => $this->dosen->id,
                'name' => $this->dosen->user?->name,
                'kode_dosen' => $this->dosen->kode_dosen,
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
