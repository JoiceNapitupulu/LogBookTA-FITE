<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTugasAkhirPembimbingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'dosen_pembimbing_1_id' => ['required', 'integer', 'exists:dosen_profiles,id'],
            'dosen_pembimbing_2_id' => ['nullable', 'integer', 'exists:dosen_profiles,id', 'different:dosen_pembimbing_1_id'],
            'alasan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'dosen_pembimbing_1_id.required' => 'Dosen Pembimbing 1 wajib dipilih.',
            'dosen_pembimbing_2_id.different' => 'Pembimbing 1 dan Pembimbing 2 harus berbeda.',
        ];
    }
}
