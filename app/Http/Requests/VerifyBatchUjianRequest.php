<?php

namespace App\Http\Requests;

use App\Models\BatchTa;
use App\Models\UjianTa;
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('status_dokumen') !== 'berkas_lengkap') {
                return;
            }

            $batchTa = $this->route('batchTa');
            $ujian = $this->route('ujian');
            if (! $batchTa instanceof BatchTa) {
                $batchTa = BatchTa::find($batchTa);
            }
            if (! $ujian instanceof UjianTa) {
                $ujian = UjianTa::find($ujian);
            }

            // Let the controller return 404 for cross-batch IDs without exposing their approval state.
            if (! $batchTa || ! $ujian || (int) $ujian->tugasAkhir?->batch_ta_id !== (int) $batchTa->id) {
                return;
            }

            if (! $ujian->allSupervisorsApproved()) {
                $validator->errors()->add('status_dokumen', 'Seluruh dosen pembimbing harus menyetujui Form Siap Maju sebelum berkas dinyatakan lengkap.');
            }

            if ($ujian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR
                && (blank($ujian->file_bukti_plagiarisme) || blank($ujian->file_persetujuan_naskah))) {
                $validator->errors()->add('status_dokumen', 'Bukti cek plagiarisme dan persetujuan naskah wajib tersedia sebelum verifikasi sidang akhir.');
            }

        });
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
