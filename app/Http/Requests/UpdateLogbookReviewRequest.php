<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLogbookReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isDosen();
    }

    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', 'in:revisi,disetujui'],
            'catatan_dosen' => ['required', 'string'],
            'file_revisi_dosen' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:25600'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_dosen.required' => 'Catatan evaluasi dosen wajib diisi.',
            'file_revisi_dosen.mimes' => 'Format dokumen harus PDF atau Word (DOC/DOCX).',
        ];
    }
}
