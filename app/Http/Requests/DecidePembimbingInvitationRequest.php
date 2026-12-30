<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecidePembimbingInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'string', Rule::in(['diterima', 'ditolak'])],
            'catatan_koordinator' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'keputusan.required' => 'Keputusan penetapan Koordinator TA wajib dipilih.',
            'keputusan.in' => 'Keputusan harus berupa diterima atau ditolak.',
        ];
    }
}
