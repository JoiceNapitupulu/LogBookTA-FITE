<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchRondeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'ronde_aktif' => ['required', 'string', Rule::in(['1', '2', '3', 'extra', 'ditutup'])],
            'durasi_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'ronde_mulai_at' => ['nullable', 'date'],
            'ronde_selesai_at' => ['nullable', 'date', 'after:ronde_mulai_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'ronde_aktif.required' => 'Pilih ronde seleksi yang akan diaktifkan.',
            'ronde_aktif.in' => 'Pilihan ronde tidak valid.',
            'durasi_jam.min' => 'Durasi ronde minimal 1 jam.',
            'durasi_jam.max' => 'Durasi ronde maksimal 168 jam.',
            'ronde_selesai_at.after' => 'Waktu selesai ronde harus setelah waktu mulai.',
        ];
    }
}
