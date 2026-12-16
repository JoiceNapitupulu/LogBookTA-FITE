<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreArsipRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isTA() || $user->isKoordinator());
    }

    public function rules(): array
    {
        return [
            'tugas_akhir_id' => ['required', 'integer', 'exists:tugas_akhir,id'],
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:20'],
            'prodi' => ['required', 'in:S1 Informatika,S1 Sistem Informasi,S1 Teknik Elektro'],
            'tahun_lulus' => ['required', 'integer', 'min:2010', 'max:2030'],
            'nama_dospem_1' => ['required', 'string', 'max:255'],
            'nama_dospem_2' => ['nullable', 'string', 'max:255'],
            'kata_kunci' => ['required', 'string', 'max:255'],
            'abstrak' => ['required', 'string'],
            'file_dokumen' => ['required', 'file', 'mimes:pdf', 'max:51200'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $eligible = \App\Models\TugasAkhir::query()
                ->whereKey($this->input('tugas_akhir_id'))
                ->where('status', 'lulus_final')
                ->whereHas('ujianTa', function ($query): void {
                    $query->where('jenis_ujian', \App\Models\UjianTa::JENIS_UJIAN_SIDANG_AKHIR)
                        ->where('status_ujian', 'lulus')
                        ->whereIn('status_revisi', ['revisi_disetujui', 'tidak_ada']);
                })
                ->exists();

            if (! $eligible) {
                $validator->errors()->add('tugas_akhir_id', 'Tugas Akhir hanya dapat diarsipkan setelah sidang akhir lulus final dan revisi disetujui atau dinyatakan tidak ada.');
            }
        });
    }
}
