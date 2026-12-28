<?php

namespace App\Http\Requests;

use App\Models\TugasAkhir;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreArsipRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && $user->isTA());
    }

    public function rules(): array
    {
        return [
            'tugas_akhir_id' => [
                'required',
                'integer',
                'exists:tugas_akhir,id',
                Rule::unique('arsip_tugas_akhir', 'tugas_akhir_id'),
            ],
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

    public function messages(): array
    {
        return [
            'tugas_akhir_id.unique' => 'Tugas Akhir ini sudah pernah diarsipkan ke Pustaka TA Terdahulu.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('tugas_akhir_id')) {
                return;
            }

            $ta = TugasAkhir::query()->whereKey($this->input('tugas_akhir_id'))->first();
            if (! $ta) {
                return;
            }

            $eligible = TugasAkhir::query()
                ->whereKey($ta->id)
                ->eligiblePerpustakaanClear()
                ->exists();

            if (! $eligible) {
                $validator->errors()->add(
                    'tugas_akhir_id',
                    'Tugas Akhir hanya dapat diarsipkan setelah sidang akhir lulus final dan revisi disetujui atau dinyatakan tidak ada.'
                );

                return;
            }

            if (! $ta->isPerpustakaanClear()) {
                $validator->errors()->add(
                    'tugas_akhir_id',
                    'Tugas Akhir belum dinyatakan Clear & Final oleh Perpustakaan sehingga belum dapat dipublikasikan.'
                );

                return;
            }

            if ($ta->arsip()->exists()) {
                $validator->errors()->add(
                    'tugas_akhir_id',
                    'Tugas Akhir ini sudah pernah diarsipkan ke Pustaka TA Terdahulu.'
                );
            }
        });
    }
}
