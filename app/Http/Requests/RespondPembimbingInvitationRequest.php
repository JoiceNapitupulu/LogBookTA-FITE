<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondPembimbingInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDosen() ?? false;
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'string', Rule::in(['diterima', 'ditolak'])],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'keputusan.required' => 'Keputusan undangan wajib dipilih.',
            'keputusan.in' => 'Keputusan harus berupa diterima atau ditolak.',
        ];
    }
}
