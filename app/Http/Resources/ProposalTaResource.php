<?php

namespace App\Http\Resources;

use App\Models\ProposalTa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProposalTaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isPending = in_array($this->status, [ProposalTa::STATUS_DIAJUKAN, ProposalTa::STATUS_TAHAP1_DIREVIEW], true);
        // Blind review: sembunyikan identitas mahasiswa dari dosen non-koordinator saat proposal masih menunggu keputusan.
        $isBlind = $isPending && $user && $user->isDosen() && ! $user->isKoordinator();

        return [
            'id' => $this->id,
            'batch_ta_id' => $this->batch_ta_id,
            'topik_ta_id' => $this->topik_ta_id,
            'sumber_topik' => $this->sumber_topik,
            'is_mandiri' => $this->isTopikMandiri(),
            'attempt' => (int) $this->attempt,
            'judul_proposal' => $this->judul_proposal,
            'ringkasan' => $this->ringkasan,
            'file_proposal_path' => $this->file_proposal,
            'link_gdrive' => $this->link_ecourse,
            'status' => $this->status,
            'is_blind_review' => $isBlind,
            'catatan_review' => $this->catatan_review ?? $this->catatan_dosen,
            'tanggal_keputusan' => $this->tanggal_keputusan?->toIso8601String(),
            'topik' => $this->whenLoaded('topik', fn () => $this->topik ? [
                'id' => $this->topik->id,
                'judul_topik' => $this->topik->judul_topik,
                'bidang' => $this->topik->bidang,
                'prodi' => $this->topik->prodi,
            ] : null),
            'ketua' => $isBlind ? null : $this->whenLoaded('mahasiswa', fn () => $this->mahasiswa ? [
                'id' => $this->mahasiswa->id,
                'nim' => $this->mahasiswa->nim,
                'name' => $this->mahasiswa->user?->name,
                'prodi' => $this->mahasiswa->prodi,
            ] : null),
            'anggota' => $isBlind ? [] : $this->whenLoaded('anggota', fn () => $this->anggota->map(fn ($m) => [
                'id' => $m->id,
                'nim' => $m->nim,
                'name' => $m->user?->name,
                'prodi' => $m->prodi,
                'peran' => $m->pivot->peran ?? 'anggota',
            ])->values()),
            'kandidat_dosen' => $this->whenLoaded('kandidatDosen', fn () => $this->kandidatDosen->map(fn ($k) => [
                'dosen_id' => $k->dosen_id,
                'name' => $k->dosen?->user?->name,
                'kode_dosen' => $k->dosen?->kode_dosen,
                'urutan' => (int) $k->urutan,
                'status' => $k->status,
                'catatan_review' => $k->catatan_review,
                'reviewed_at' => $k->reviewed_at?->toIso8601String(),
            ])->values()),
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->user?->name,
                'kode_dosen' => $this->reviewer->kode_dosen,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
