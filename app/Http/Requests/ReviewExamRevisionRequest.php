<?php

namespace App\Http\Requests;

use App\Models\UjianTa;
use Illuminate\Foundation\Http\FormRequest;

class ReviewExamRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ujian = $this->route('ujian');
        $profileId = $user?->dosenProfile?->id;

        return $user?->isDosen()
            && $ujian instanceof UjianTa
            && $ujian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR
            && $ujian->status_revisi === 'menunggu_revisi'
            && $profileId
            && in_array((int) $profileId, [(int) $ujian->dosen_penguji_1_id, (int) $ujian->dosen_penguji_2_id], true);
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:revisi_disetujui'],
            'catatan_revisi_penguji' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
