<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvitePembimbing2Request extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDosen() ?? false;
    }

    public function rules(): array
    {
        return [
            'invited_dosen_id' => ['required', 'integer', 'exists:dosen_profiles,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'invited_dosen_id.required' => 'Pilih dosen yang akan diusulkan sebagai Pembimbing 2.',
            'invited_dosen_id.exists' => 'Dosen yang dipilih tidak ditemukan.',
        ];
    }
}
