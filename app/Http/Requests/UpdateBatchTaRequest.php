<?php

namespace App\Http\Requests;

use App\Models\BatchTa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchTaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isKoordinator();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('enroll_key') && is_string($this->enroll_key)) {
            $this->merge([
                'enroll_key' => trim($this->enroll_key),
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
                'required',
                'string',
                'alpha_dash:ascii',
                'min:6',
                'max:32',
                Rule::unique('batch_ta', 'enroll_key')->ignore($batchId),
            ],
            'status' => ['required', Rule::in(BatchTa::STATUS_LIST)],
            'max_kuota_dospem' => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama Batch TA wajib diisi.',
            'nama.max' => 'Nama Batch TA maksimal 150 karakter.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.max' => 'Tahun ajaran maksimal 20 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'enroll_key.required' => 'Enroll key wajib diisi saat memperbarui batch.',
            'enroll_key.alpha_dash' => 'Enroll key hanya boleh berisi huruf, angka, strip (-), atau garis bawah (_).',
            'enroll_key.min' => 'Enroll key minimal 6 karakter.',
            'enroll_key.max' => 'Enroll key maksimal 32 karakter.',
            'enroll_key.unique' => 'Enroll key ini sudah digunakan pada batch lain.',
            'status.required' => 'Status batch wajib dipilih.',
            'status.in' => 'Status batch tidak valid.',
            'max_kuota_dospem.required' => 'Maksimal kuota dosen pembimbing wajib diisi.',
            'max_kuota_dospem.integer' => 'Maksimal kuota dosen pembimbing harus berupa angka bulat.',
            'max_kuota_dospem.min' => 'Maksimal kuota dosen pembimbing minimal 1.',
            'max_kuota_dospem.max' => 'Maksimal kuota dosen pembimbing maksimal 10.',
        ];
    }
}
