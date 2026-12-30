<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TopikTaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $calonPembimbing = $this->whenLoaded('dosens', fn () => $this->dosens
            ->sortBy(fn ($d) => (int) ($d->pivot->urutan ?? 99))
            ->values()
            ->map(fn ($d) => [
                'id' => $d->id,
                'user_id' => $d->user_id,
                'name' => $d->user?->name,
                'kode_dosen' => $d->kode_dosen,
                'prodi' => $d->prodi,
                'urutan' => (int) ($d->pivot->urutan ?? 1),
            ]));

        return [
            'id' => $this->id,
            'batch_ta_id' => $this->batch_ta_id,
            'judul_topik' => $this->judul_topik,
            'deskripsi' => $this->deskripsi,
            'bidang' => $this->bidang,
            'prodi' => $this->prodi,
            'kuota' => (int) $this->kuota,
            'status' => $this->status,
            'is_published' => $this->isDipublikasikan(),
            'jumlah_proposal' => $this->when(isset($this->proposals_count), (int) $this->proposals_count),
            'jumlah_lolos' => $this->when(isset($this->lolos_count), (int) $this->lolos_count),
            'calon_pembimbing' => $calonPembimbing,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
