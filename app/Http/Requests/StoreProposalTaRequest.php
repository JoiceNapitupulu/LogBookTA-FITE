<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProposalTaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswaTa() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $topik = $this->route('topik');

        // Jika form topik dosen mengirim kandidat_2_id / kandidat_3_id terpisah,
        // susun menjadi kandidat_dosen_ids dengan dosen pemilik topik terkunci di posisi #1.
        if (
            $topik
            && ! $this->has('kandidat_dosen_ids')
            && ($this->filled('kandidat_2_id') || $this->filled('kandidat_3_id'))
        ) {
            $ownerId = $topik->dosen_id ?: $topik->dosens()->orderBy('topik_ta_dosen.urutan')->value('dosen_profiles.id');
            $this->merge([
                'kandidat_dosen_ids' => array_values(array_filter([
                    $ownerId ? (int) $ownerId : null,
                    $this->filled('kandidat_2_id') ? (int) $this->input('kandidat_2_id') : null,
                    $this->filled('kandidat_3_id') ? (int) $this->input('kandidat_3_id') : null,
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
                ? ['required', 'array', 'size:3']
                : ['sometimes', 'array', 'size:3'],
            'kandidat_dosen_ids.*' => ['required', 'integer', 'distinct', 'exists:dosen_profiles,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $topik = $this->route('topik');
            if (! $topik || ! $this->has('kandidat_dosen_ids')) {
                return;
            }

            $kandidatIds = $this->input('kandidat_dosen_ids');
            if (! is_array($kandidatIds) || count($kandidatIds) === 0) {
                return;
            }

            $ownerId = $topik->dosen_id ?: $topik->dosens()->orderBy('topik_ta_dosen.urutan')->value('dosen_profiles.id');
            if ($ownerId && (int) $kandidatIds[0] !== (int) $ownerId) {
                $validator->errors()->add(
                    'kandidat_dosen_ids',
                    'Kandidat 1 wajib merupakan dosen pemilik topik dan tidak dapat diubah.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'judul_proposal.required' => 'Judul Proposal Topik wajib diisi.',
            'file_proposal.required' => 'Dokumen Proposal Topik (PDF atau DOCX) wajib diunggah.',
            'file_proposal.mimes' => 'Format dokumen proposal harus berupa PDF atau DOCX.',
            'file_proposal.max' => 'Ukuran dokumen proposal maksimal 25 MB.',
            'kandidat_dosen_ids.required' => 'Pilih 3 kandidat dosen pembimbing secara berurutan.',
            'kandidat_dosen_ids.size' => 'Jumlah kandidat dosen pembimbing harus tepat 3 dosen berbeda.',
            'kandidat_dosen_ids.*.distinct' => 'Setiap kandidat dosen pembimbing harus berbeda.',
            'kandidat_dosen_ids.*.exists' => 'Dosen kandidat yang dipilih tidak ditemukan.',
        ];
    }
}
