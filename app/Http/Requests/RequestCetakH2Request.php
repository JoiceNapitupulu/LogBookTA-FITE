<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestCetakH2Request extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswaTa() ?? false;
    }

    public function rules(): array
    {
        return [
            'cetak_h2_catatan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
