<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBatchMinNotulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'min_notula_sempro' => ['required', 'integer', 'min:0', 'max:50'],
            'min_notula_ta1' => ['required', 'integer', 'min:0', 'max:50'],
            'min_notula_semhas' => ['required', 'integer', 'min:0', 'max:50'],
            'min_notula_sidang' => ['required', 'integer', 'min:0', 'max:50'],
        ];
    }
}
