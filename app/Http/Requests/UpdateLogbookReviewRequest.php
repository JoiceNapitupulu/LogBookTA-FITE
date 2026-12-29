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
            'catatan_dosen' => ['nullable', 'string'],
            'file_revisi_dosen' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:25600'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_revisi_dosen.mimes' => 'Format dokumen harus PDF atau Word (DOC/DOCX).',
        ];
    }
}
