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

        if (! $user?->isDosen() || ! $ujian instanceof UjianTa || ! $profileId) {
            return false;
        }

        if ($ujian->is_hasil_terkunci || $ujian->status_revisi !== 'menunggu_revisi') {
            return false;
        }

        $ujian->loadMissing('tugasAkhir');
        $ta = $ujian->tugasAkhir;
        $allowedIds = array_filter([
            (int) $ujian->dosen_penguji_1_id,
            (int) $ujian->dosen_penguji_2_id,
            (int) $ta?->dosen_pembimbing_1_id,
            (int) $ta?->dosen_pembimbing_2_id,
        ]);

        return in_array((int) $profileId, $allowedIds, true);
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:revisi_disetujui,perlu_perbaikan'],
            'catatan_revisi_penguji' => ['nullable', 'required_if:keputusan,perlu_perbaikan', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'keputusan.required' => 'Keputusan review revisi wajib dipilih.',
            'keputusan.in' => 'Keputusan harus Setujui atau Perlu Perbaikan Ulang.',
            'catatan_revisi_penguji.required_if' => 'Catatan wajib diisi ketika meminta perbaikan ulang.',
        ];
    }
}
