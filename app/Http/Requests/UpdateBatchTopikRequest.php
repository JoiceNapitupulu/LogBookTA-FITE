<?php

namespace App\Http\Requests;

use App\Models\BatchTa;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBatchTopikRequest extends FormRequest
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

    public function rules(): array
    {
        return [
            'judul_topik' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'bidang' => ['nullable', 'string', 'max:100'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:100'],
            'prodi' => ['nullable', 'string', 'in:S1 Informatika,S1 Sistem Informasi,S1 Teknik Elektro,Semua Prodi'],
            'status' => ['nullable', 'string', 'in:draft,dipublikasikan,ditutup'],
            'dosen_ids' => ['required', 'array', 'min:1', 'max:2'],
            'dosen_ids.*' => ['required', 'integer', 'distinct', 'exists:dosen_profiles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul_topik.required' => 'Judul topik penelitian wajib diisi.',
            'judul_topik.max' => 'Judul topik maksimal 255 karakter.',
            'prodi.in' => 'Program studi yang dipilih tidak valid.',
            'status.in' => 'Status publikasi topik tidak valid.',
            'dosen_ids.required' => 'Minimal 1 calon dosen pembimbing wajib dipilih.',
            'dosen_ids.array' => 'Format daftar calon dosen pembimbing tidak valid.',
            'dosen_ids.min' => 'Minimal 1 calon dosen pembimbing wajib dipilih.',
            'dosen_ids.max' => 'Maksimal 2 calon dosen pembimbing yang dapat dipilih untuk satu topik.',
            'dosen_ids.*.distinct' => 'Calon dosen pembimbing tidak boleh duplikat dalam satu topik.',
            'dosen_ids.*.exists' => 'Calon dosen pembimbing yang dipilih tidak ditemukan.',
        ];
    }
}
