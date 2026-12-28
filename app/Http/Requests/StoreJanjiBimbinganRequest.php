<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJanjiBimbinganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && (auth()->user()->isMahasiswaTa() || auth()->user()->isDosen());
    }

    public function rules(): array
    {
        $isMahasiswa = $this->user()?->isMahasiswa() ?? false;

        return [
            'tugas_akhir_id' => ['nullable', 'exists:tugas_akhir,id'],
            'dosen_id' => $isMahasiswa
                ? ['required', 'integer', 'exists:dosen_profiles,id']
                : ['nullable', 'exists:dosen_profiles,id'],
            'tanggal_waktu' => ['required', 'date'],
            'topik_pembahasan' => ['required', 'string', 'max:255'],
            'metode' => ['required', 'in:offline,online'],
            'lokasi_atau_link' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'dosen_id.required' => 'Dosen pembimbing wajib dipilih.',
            'dosen_id.exists' => 'Dosen pembimbing tidak valid.',
            'tanggal_waktu.required' => 'Tanggal dan waktu pertemuan wajib diisi.',
            'topik_pembahasan.required' => 'Topik pembahasan wajib diisi.',
        ];
    }
}
