<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProposalTaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswaTa() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $topik = $this->route('topik');

        // Pada topik mandiri, gabungkan pembimbing_1_id (wajib) & pembimbing_2_id (opsional)
        // menjadi array kandidat_dosen_ids sesuai Pedoman TA IT Del (1–2 dosen pembimbing).
        if (
            $topik === null
            && ! $this->has('kandidat_dosen_ids')
            && ($this->filled('pembimbing_1_id') || $this->filled('pembimbing_2_id'))
        ) {
            $this->merge([
                'kandidat_dosen_ids' => array_values(array_filter([
                    $this->filled('pembimbing_1_id') ? (int) $this->input('pembimbing_1_id') : null,
                    $this->filled('pembimbing_2_id') ? (int) $this->input('pembimbing_2_id') : null,
                ], fn ($val) => $val !== null)),
            ]);
        }
    }

    public function rules(): array
    {
        $topik = $this->route('topik');
        $isMandiri = $topik === null;

        return [
            'topik_ta_id' => $isMandiri
                ? ['nullable']
                : ['nullable', 'integer', Rule::in([$topik->id])],
            'judul_proposal' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string'],
            'link_ecourse' => ['nullable', 'url', 'max:500'],
            'file_proposal' => ['required', 'file', 'mimes:pdf,docx', 'max:25600'],
            'anggota_ids' => ['nullable', 'array', 'max:2'],
            'anggota_ids.*' => ['required', 'integer', 'distinct', 'exists:mahasiswa_profiles,id'],
            'kandidat_dosen_ids' => $isMandiri
                ? ['required', 'array', 'min:1', 'max:2']
                : ['nullable', 'array', 'max:2'],
            'kandidat_dosen_ids.*' => ['required', 'integer', 'distinct', 'exists:dosen_profiles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul_proposal.required' => 'Judul Proposal Topik wajib diisi.',
            'file_proposal.required' => 'Dokumen Proposal Topik (PDF atau DOCX) wajib diunggah.',
            'file_proposal.mimes' => 'Format dokumen proposal harus berupa PDF atau DOCX.',
            'file_proposal.max' => 'Ukuran dokumen proposal maksimal 25 MB.',
            'link_ecourse.url' => 'Tautan Google Drive harus berupa URL yang valid.',
            'kandidat_dosen_ids.required' => 'Usulkan 1 hingga 2 calon dosen pembimbing.',
            'kandidat_dosen_ids.min' => 'Usulkan minimal 1 calon dosen pembimbing utama.',
            'kandidat_dosen_ids.max' => 'Maksimal 2 calon dosen pembimbing (1 utama dan 1 pendamping).',
            'kandidat_dosen_ids.*.distinct' => 'Calon dosen pembimbing utama dan pendamping harus berbeda.',
            'kandidat_dosen_ids.*.exists' => 'Calon dosen pembimbing yang dipilih tidak ditemukan.',
        ];
    }
}
