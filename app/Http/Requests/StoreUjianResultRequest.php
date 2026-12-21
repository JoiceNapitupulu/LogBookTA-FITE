<?php

namespace App\Http\Requests;

use App\Models\UjianTa;
use Illuminate\Foundation\Http\FormRequest;

class StoreUjianResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ujian = $this->route('ujian');
        $profileId = $user?->dosenProfile?->id;

        return $user && ($user->isKoordinator() || ($user->isDosen() && $ujian instanceof UjianTa && $profileId
            && in_array((int) $profileId, [(int) $ujian->dosen_penguji_1_id, (int) $ujian->dosen_penguji_2_id], true)));
    }

    public function rules(): array
    {
        return [
            'status_ujian' => ['required', 'in:lulus,revisi,revisi_minor,revisi_mayor,tidak_lulus'],
            'catatan_hasil_ujian' => ['nullable', 'string', 'max:2000'],
            'revisi_diperlukan' => ['nullable', 'boolean'],
        ];
    }
}
