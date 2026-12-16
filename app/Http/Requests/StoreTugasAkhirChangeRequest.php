<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTugasAkhirChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswaTa() ?? false;
    }

    public function rules(): array
    {
        return [
            'tugas_akhir_id' => ['required', 'exists:tugas_akhir,id'],
            'judul_baru' => ['nullable', 'string', 'max:255'],
            'dosen_pembimbing_baru_id' => ['nullable', 'exists:dosen_profiles,id'],
            'alasan' => ['required', 'string', 'max:1500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (blank($this->input('judul_baru')) && blank($this->input('dosen_pembimbing_baru_id'))) {
                $validator->errors()->add('judul_baru', 'Isi judul baru atau pilih dosen pembimbing baru.');
            }
        });
    }
}
