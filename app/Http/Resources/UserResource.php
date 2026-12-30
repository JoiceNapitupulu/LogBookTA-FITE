<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'is_koordinator' => $this->isKoordinator(),
            'is_mahasiswa_ta' => $this->isMahasiswaTa(),
            'avatar_url' => $this->avatar_path
                ? url("/profil/avatar/{$this->id}")
                : null,
            'mahasiswa_profile' => $this->whenLoaded('mahasiswaProfile', function () {
                if (! $this->mahasiswaProfile) {
                    return null;
                }

                return [
                    'id' => $this->mahasiswaProfile->id,
                    'nim' => $this->mahasiswaProfile->nim,
                    'prodi' => $this->mahasiswaProfile->prodi,
                    'angkatan' => $this->mahasiswaProfile->resolvedAngkatan(),
                    'tingkat' => $this->mahasiswaProfile->tingkat(),
                    'tingkat_label' => $this->mahasiswaProfile->tingkatLabel(),
                    'is_ta' => $this->mahasiswaProfile->isEligibleTa(),
                ];
            }),
            'dosen_profile' => $this->whenLoaded('dosenProfile', function () {
                if (! $this->dosenProfile) {
                    return null;
                }

                return [
                    'id' => $this->dosenProfile->id,
                    'nidn' => $this->dosenProfile->nidn,
                    'kode_dosen' => $this->dosenProfile->kode_dosen,
                    'prodi' => $this->dosenProfile->prodi,
                    'is_koordinator_ta' => (bool) $this->dosenProfile->is_koordinator_ta,
                    'sisa_kuota_bimbingan' => $this->dosenProfile->sisa_kuota_bimbingan,
                ];
            }),
        ];
    }
}
