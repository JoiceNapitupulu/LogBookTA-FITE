<?php

namespace App\Http\Requests;

use App\Models\TugasAkhir;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VerifyPerpustakaanClearRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && ($user->isTA() || $user->isKoordinator()));
    }

    public function rules(): array
    {
        return [
            'catatan_perpustakaan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $ta = $this->route('tugasAkhir');

            $eligible = $ta instanceof TugasAkhir
                && TugasAkhir::query()
                    ->whereKey($ta->id)
                    ->eligiblePerpustakaanClear()
                    ->exists();

            if (! $eligible) {
                $validator->errors()->add(
                    'tugas_akhir',
                    'Tugas Akhir hanya dapat diverifikasi Clear & Final Perpustakaan setelah berstatus lulus final dan revisi sidang akhir disetujui atau tidak ada.'
                );
            }
        });
    }
}
