<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportBatchTopikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'file_csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_csv.required' => 'File CSV daftar topik wajib diunggah.',
            'file_csv.mimes' => 'File impor harus berformat CSV.',
            'file_csv.max' => 'Ukuran file CSV maksimal 5 MB.',
        ];
    }
}
