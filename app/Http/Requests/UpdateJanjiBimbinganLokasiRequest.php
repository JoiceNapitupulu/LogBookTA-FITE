<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJanjiBimbinganLokasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && (auth()->user()->isMahasiswaTa() || auth()->user()->isDosen());
    }

    public function rules(): array
    {
        return [
            'metode' => ['nullable', 'in:offline,online'],
            'lokasi_atau_link' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'lokasi_atau_link.required' => 'Lokasi ruangan atau tautan meeting wajib diisi.',
            'lokasi_atau_link.max' => 'Lokasi ruangan atau tautan maksimal 255 karakter.',
            'metode.in' => 'Metode pertemuan harus offline atau online.',
        ];
    }
}
