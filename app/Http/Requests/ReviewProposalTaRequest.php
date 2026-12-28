<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewProposalTaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $proposal = $this->route('proposal');
        $dosen = $user?->dosenProfile;

        if (! $user?->isDosen() || ! $dosen || ! $proposal) {
            return false;
        }

        if ($proposal->kandidatDosen()->where('dosen_id', $dosen->id)->exists()) {
            return true;
        }

        $topik = $proposal->topik;

        return $topik !== null && (
            (int) $dosen->id === (int) $topik->dosen_id
            || $topik->dosens()->where('dosen_profiles.id', $dosen->id)->exists()
        );
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:diterima,ditolak,lolos,tidak_lolos'],
            'catatan_dosen' => ['nullable', 'string', 'max:1000'],
            'catatan_review' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
