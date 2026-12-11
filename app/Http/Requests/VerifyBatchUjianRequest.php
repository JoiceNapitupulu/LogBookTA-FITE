<?php

namespace App\Http\Requests;

use App\Models\BatchTa;
use Illuminate\Foundation\Http\FormRequest;

class VerifyBatchUjianRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->isKoordinator()) {
            return false;
        }

        $batchTa = $this->route('batchTa');
        if (! $batchTa instanceof BatchTa) {
            $batchTa = BatchTa::find($batchTa);
        }

        return $batchTa !== null && $batchTa->isManagedBy($user);
    }

    public function rules(): array
    {
        return [
            'status_dokumen' => ['required', 'in:berkas_lengkap,berkas_kurang'],
            'catatan_verifikasi_ta' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_dokumen.required' => 'Keputusan kelengkapan berkas wajib dipilih.',
            'status_dokumen.in' => 'Status kelengkapan berkas yang dipilih tidak valid.',
            'catatan_verifikasi_ta.max' => 'Catatan verifikasi maksimal 2000 karakter.',
        ];
    }
}
