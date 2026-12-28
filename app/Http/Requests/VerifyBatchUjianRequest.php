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
            'dosen_penguji_1_id' => ['nullable', 'exists:dosen_profiles,id'],
            'dosen_penguji_2_id' => ['nullable', 'exists:dosen_profiles,id', 'different:dosen_penguji_1_id'],
            'tanggal_ujian' => ['nullable', 'date'],
            'jam_mulai' => ['nullable', 'required_with:tanggal_ujian', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'required_with:tanggal_ujian', 'date_format:H:i', 'after:jam_mulai'],
            'catatan_verifikasi_ta' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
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

            if (! $ujian->allSupervisorsApproved()) {
                $validator->errors()->add('dosen_penguji_1_id', 'Dosen Penguji baru dapat ditetapkan setelah seluruh dosen pembimbing menyetujui Form Siap Maju.');

                return;
            }

            if (! $this->filled('dosen_penguji_1_id')) {
                $validator->errors()->add('dosen_penguji_1_id', 'Dosen Penguji 1 wajib dipilih.');
            }
            if (! $this->filled('dosen_penguji_2_id')) {
                $validator->errors()->add('dosen_penguji_2_id', 'Dosen Penguji 2 wajib dipilih.');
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
            'catatan_verifikasi_ta.max' => 'Catatan Koordinator maksimal 2000 karakter.',
            'dosen_penguji_1_id.exists' => 'Dosen Penguji 1 yang dipilih tidak valid.',
            'dosen_penguji_2_id.exists' => 'Dosen Penguji 2 yang dipilih tidak valid.',
            'dosen_penguji_2_id.different' => 'Dosen Penguji 1 dan Dosen Penguji 2 harus merupakan dosen yang berbeda.',
        ];
    }
}
