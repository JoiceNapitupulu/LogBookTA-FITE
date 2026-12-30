<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PembimbingInvitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tugas_akhir_id' => $this->tugas_akhir_id,
            'status' => $this->status,
            'catatan' => $this->catatan,
            'catatan_koordinator' => $this->catatan_koordinator,
            'responded_at' => $this->responded_at?->toIso8601String(),
            'decided_at' => $this->decided_at?->toIso8601String(),
            'tugas_akhir' => $this->whenLoaded('tugasAkhir', fn () => $this->tugasAkhir ? [
                'id' => $this->tugasAkhir->id,
                'kode_ta' => $this->tugasAkhir->kode_ta,
                'judul' => $this->tugasAkhir->judul,
                'prodi' => $this->tugasAkhir->prodi,
                'batch_ta_id' => $this->tugasAkhir->batch_ta_id,
            ] : null),
            'invited_by' => $this->whenLoaded('invitedBy', fn () => $this->invitedBy ? [
                'dosen_id' => $this->invitedBy->id,
                'name' => $this->invitedBy->user?->name,
                'kode_dosen' => $this->invitedBy->kode_dosen,
            ] : null),
            'invited_dosen' => $this->whenLoaded('invitedDosen', fn () => $this->invitedDosen ? [
                'dosen_id' => $this->invitedDosen->id,
                'name' => $this->invitedDosen->user?->name,
                'kode_dosen' => $this->invitedDosen->kode_dosen,
                'prodi' => $this->invitedDosen->prodi,
            ] : null),
            'decided_by' => $this->whenLoaded('decidedBy', fn () => $this->decidedBy ? [
                'id' => $this->decidedBy->id,
                'name' => $this->decidedBy->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
