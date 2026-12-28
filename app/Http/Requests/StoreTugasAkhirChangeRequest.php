<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'judul_baru' => ['required', 'string', 'max:255'],
            'alasan' => ['required', 'string', 'max:1500'],
            'dosen_pembimbing_baru_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul_baru.required' => 'Judul Tugas Akhir baru wajib diisi.',
            'alasan.required' => 'Alasan pergantian judul wajib diisi.',
            'dosen_pembimbing_baru_id.prohibited' => 'Pergantian dosen pembimbing hanya dapat dilakukan langsung oleh Koordinator TA.',
        ];
    }
}
