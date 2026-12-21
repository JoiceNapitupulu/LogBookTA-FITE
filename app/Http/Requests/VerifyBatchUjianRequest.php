<?php

namespace App\Http\Requests;

use App\Models\BatchTa;
use App\Models\TugasAkhir;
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
            'dosen_penguji_1_id' => ['nullable', 'exists:dosen_profiles,id'],
            'dosen_penguji_2_id' => ['nullable', 'exists:dosen_profiles,id', 'different:dosen_penguji_1_id'],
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
            $belongsToBatch = $batchTa && $ujian && TugasAkhir::aktif()
                ->forBatch($batchTa)
                ->whereKey($ujian->tugas_akhir_id)
                ->exists();
            if (! $belongsToBatch) {
                return;
            }

            if (! $this->filled('dosen_penguji_1_id')) {
                $validator->errors()->add('dosen_penguji_1_id', 'Dosen Penguji 1 wajib dipilih saat berkas dinyatakan lengkap.');
            }
            if (! $this->filled('dosen_penguji_2_id')) {
                $validator->errors()->add('dosen_penguji_2_id', 'Dosen Penguji 2 wajib dipilih saat berkas dinyatakan lengkap.');
            }

            if (! $ujian->allSupervisorsApproved()) {
                $validator->errors()->add('status_dokumen', 'Seluruh dosen pembimbing harus menyetujui Form Siap Maju sebelum berkas dinyatakan lengkap.');
            }

            $ujian->loadMissing('tugasAkhir');
            $supervisors = array_filter([
                (int) $ujian->tugasAkhir?->dosen_pembimbing_1_id,
                (int) $ujian->tugasAkhir?->dosen_pembimbing_2_id,
            ]);
            if ($this->filled('dosen_penguji_1_id') && in_array((int) $this->input('dosen_penguji_1_id'), $supervisors, true)) {
                $validator->errors()->add('dosen_penguji_1_id', 'Dosen Penguji 1 tidak boleh merupakan Dosen Pembimbing tim ini.');
            }
            if ($this->filled('dosen_penguji_2_id') && in_array((int) $this->input('dosen_penguji_2_id'), $supervisors, true)) {
                $validator->errors()->add('dosen_penguji_2_id', 'Dosen Penguji 2 tidak boleh merupakan Dosen Pembimbing tim ini.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'status_dokumen.required' => 'Keputusan kelengkapan berkas wajib dipilih.',
            'status_dokumen.in' => 'Status kelengkapan berkas yang dipilih tidak valid.',
            'catatan_verifikasi_ta.max' => 'Catatan verifikasi maksimal 2000 karakter.',
            'dosen_penguji_1_id.required_if' => 'Dosen Penguji 1 wajib dipilih saat berkas dinyatakan lengkap.',
            'dosen_penguji_1_id.exists' => 'Dosen Penguji 1 yang dipilih tidak valid.',
            'dosen_penguji_2_id.required_if' => 'Dosen Penguji 2 wajib dipilih saat berkas dinyatakan lengkap.',
            'dosen_penguji_2_id.exists' => 'Dosen Penguji 2 yang dipilih tidak valid.',
            'dosen_penguji_2_id.different' => 'Dosen Penguji 1 dan Dosen Penguji 2 harus merupakan dosen yang berbeda.',
        ];
    }
}
