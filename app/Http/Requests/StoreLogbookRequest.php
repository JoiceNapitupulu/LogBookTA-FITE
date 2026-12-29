<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLogbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && (auth()->user()->isMahasiswaTa() || auth()->user()->isDosen());
    }

    public function rules(): array
    {
        return [
            'tugas_akhir_id' => ['nullable', 'exists:tugas_akhir,id'],
            'dosen_id' => ['nullable', 'integer', 'exists:dosen_profiles,id'],
            'tanggal' => ['required', 'date'],
            'topik_progres' => ['required_without:bab_progresses', 'nullable', 'string', 'max:255'],
            'tahap_seminar' => ['required', 'string', Rule::in(['sempro', 'ta_1', 'semhas', 'sidang_akhir'])],
            'bab_progresses' => ['nullable', 'array'],
            'bab_progresses.*' => ['string', 'distinct', 'in:BAB 1,BAB 2,BAB 3,BAB 4,BAB 5,BAB 6,BAB 7,Pengujian,Lainnya'],
            'notula_bimbingan' => ['required_without:deskripsi_kegiatan', 'nullable', 'string'],
            'deskripsi_kegiatan' => ['required_without:notula_bimbingan', 'nullable', 'string'],
            'kendala' => ['nullable', 'string'],
            'rencana_berikutnya' => ['nullable', 'string'],
            'file_dokumen_mhs' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:25600'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal bimbingan wajib diisi.',
            'dosen_id.exists' => 'Dosen pembimbing tidak ditemukan.',
            'topik_progres.required_without' => 'Topik / fokus progres bimbingan wajib diisi.',
            'tahap_seminar.required' => 'Tahap seminar wajib dipilih.',
            'tahap_seminar.in' => 'Tahap seminar tidak valid.',
            'notula_bimbingan.required_without' => 'Isi notula bimbingan wajib diisi.',
            'deskripsi_kegiatan.required_without' => 'Isi notula / deskripsi kegiatan wajib diisi.',
            'file_dokumen_mhs.mimes' => 'Format dokumen harus PDF atau Word (DOC/DOCX).',
            'file_dokumen_mhs.max' => 'Ukuran dokumen maksimal 25 MB.',
        ];
    }
}
