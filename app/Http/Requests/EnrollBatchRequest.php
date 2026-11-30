<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnrollBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswaTa() ?? false;
    }

    public function rules(): array
    {
        return [
            'enroll_key' => ['required', 'string', 'max:32'],
        ];
    }
}
