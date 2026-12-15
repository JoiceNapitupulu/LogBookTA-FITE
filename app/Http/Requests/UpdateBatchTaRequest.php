<?php

namespace App\Http\Requests;

use App\Models\BatchTa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchTaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $batchTa = $this->route('batchTa');

        if (! $user || ! $user->isKoordinator()) {
            return false;
        }

        return ! ($batchTa instanceof BatchTa) || $batchTa->isManagedBy($user);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('enroll_key') && is_string($this->enroll_key)) {
            $trimmed = trim($this->enroll_key);
            $this->merge([
                'enroll_key' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeBatch = $this->route('batchTa');
        $batchId = $routeBatch instanceof BatchTa ? $routeBatch->id : $routeBatch;

        return [
            'nama' => ['required', 'string', 'max:150'],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'enroll_key' => [
                'nullable',
                'string',
                'alpha_dash:ascii',
                'min:6',
                'max:32',
                Rule::unique('batch_ta', 'enroll_key')->ignore($batchId),
            ],
            'min_logbook_approved' => ['nullable', 'integer', 'min:1', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama Tugas Akhir wajib diisi.',
            'nama.max' => 'Nama Tugas Akhir maksimal 150 karakter.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.max' => 'Tahun ajaran maksimal 20 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'enroll_key.alpha_dash' => 'Enrollment key hanya boleh berisi huruf, angka, strip (-), atau garis bawah (_).',
            'enroll_key.min' => 'Enrollment key minimal 6 karakter.',
            'enroll_key.max' => 'Enrollment key maksimal 32 karakter.',
            'enroll_key.unique' => 'Enrollment key ini sudah digunakan pada ruang TA lain.',
        ];
    }
}
