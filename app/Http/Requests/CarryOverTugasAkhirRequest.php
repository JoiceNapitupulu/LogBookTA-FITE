<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarryOverTugasAkhirRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'max:1000'],
            'mode' => ['nullable', 'string', Rule::in(['mengulang', 'gagal_batch_1'])],
            'anggota_lanjut' => ['sometimes', 'array', 'min:1'],
            'anggota_lanjut.*' => ['integer', 'distinct', 'exists:anggota_tugas_akhir,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Alasan atau catatan wajib diisi.',
            'anggota_lanjut.min' => 'Pilih minimal satu anggota yang melanjutkan.',
        ];
    }
}
