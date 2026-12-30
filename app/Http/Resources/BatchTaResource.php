<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BatchTaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isStaff = $user && ($user->isDosen() || $user->isTA() || $user->isBaak());

        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'tahun_ajaran' => $this->tahun_ajaran,
            'prodi' => $this->prodi,
            'deskripsi' => $this->deskripsi,
            'status' => $this->status,
            'is_open' => $this->isBuka(),
            'enroll_key' => $this->when($isStaff, $this->enroll_key),
            'is_managed' => $user ? $this->isManagedBy($user) : false,
            'min_notula' => [
                'sempro' => $this->min_notula_sempro ?? 4,
                'ta_1' => $this->min_notula_ta1 ?? (int) ($this->min_logbook_approved ?? 8),
                'semhas' => $this->min_notula_semhas ?? (int) ($this->min_logbook_approved ?? 8),
                'sidang_akhir' => $this->min_notula_sidang ?? (int) ($this->min_logbook_approved ?? 8),
            ],
            'counts' => [
                'enrollments' => $this->when(isset($this->enrollments_count), $this->enrollments_count),
                'topik' => $this->when(isset($this->topik_ta_count), $this->topik_ta_count),
                'tugas_akhir' => $this->when(isset($this->tugas_akhir_periode_count), $this->tugas_akhir_periode_count),
            ],
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'dosen_quotas' => $this->whenLoaded('dosenQuotas', fn () => $this->dosenQuotas->map(fn ($q) => [
                'dosen_id' => $q->dosen_id,
                'nama' => $q->dosen?->user?->name,
                'kode_dosen' => $q->dosen?->kode_dosen,
                'kuota_maks' => $q->kuota_maks,
                'sisa_kuota' => $q->sisa_kuota,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
