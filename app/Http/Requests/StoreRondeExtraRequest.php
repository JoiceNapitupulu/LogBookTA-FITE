<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRondeExtraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswaTa() ?? false;
    }

    public function rules(): array
    {
        return [
            'dosen_id' => ['required', 'integer', 'exists:dosen_profiles,id'],
            'judul_proposal' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string'],
            'link_ecourse' => ['nullable', 'url', 'max:500'],
            'file_proposal' => ['required', 'file', 'mimes:pdf,docx', 'max:25600'],
            'anggota_ids' => ['nullable', 'array', 'max:2'],
            'anggota_ids.*' => ['required', 'integer', 'distinct', 'exists:mahasiswa_profiles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'dosen_id.required' => 'Pilih dosen pembimbing yang masih memiliki sisa kuota.',
            'judul_proposal.required' => 'Judul proposal wajib diisi.',
            'file_proposal.required' => 'Dokumen proposal (PDF atau DOCX) wajib diunggah.',
            'file_proposal.mimes' => 'Format dokumen proposal harus berupa PDF atau DOCX.',
            'file_proposal.max' => 'Ukuran dokumen proposal maksimal 25 MB.',
        ];
    }
}
