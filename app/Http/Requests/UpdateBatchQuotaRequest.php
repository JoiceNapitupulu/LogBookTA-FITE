<?php

namespace App\Http\Requests;

use App\Models\DosenProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBatchQuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return [
            'quotas' => ['required', 'array', 'min:1'],
            'quotas.*' => ['nullable', 'integer', 'min:0', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $quotas = $this->input('quotas', []);
            if (! is_array($quotas) || $quotas === []) {
                return;
            }

            $dosenIds = collect(array_keys($quotas))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values();

            if ($dosenIds->count() !== count($quotas)) {
                $validator->errors()->add('quotas', 'Daftar ID dosen tidak valid.');
                return;
            }

            $existingCount = DosenProfile::whereIn('id', $dosenIds)->count();
            if ($existingCount !== $dosenIds->count()) {
                $validator->errors()->add('quotas', 'Terdapat dosen yang tidak ditemukan.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'quotas.required' => 'Data kuota dosen wajib dikirim.',
            'quotas.*.integer' => 'Kuota dosen harus berupa angka bulat.',
            'quotas.*.min' => 'Kuota dosen minimal 0.',
            'quotas.*.max' => 'Kuota dosen maksimal 50.',
        ];
    }
}
