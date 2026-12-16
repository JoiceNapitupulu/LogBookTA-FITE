<?php

namespace App\Http\Requests;

use App\Models\UjianTa;
use Illuminate\Foundation\Http\FormRequest;

class StoreExamRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ujian = $this->route('ujian');

        return $user?->isMahasiswaTa()
            && $ujian instanceof UjianTa
            && $ujian->jenis_ujian === UjianTa::JENIS_UJIAN_SIDANG_AKHIR
            && $ujian->status_revisi === 'menunggu_revisi'
            && $ujian->tugasAkhir?->isAnggota($user);
    }

    public function rules(): array
    {
        return [
            'file_revisi_mahasiswa' => ['nullable', 'required_without:link_revisi_mahasiswa', 'file', 'mimes:pdf,docx,zip', 'max:51200'],
            'link_revisi_mahasiswa' => ['nullable', 'required_without:file_revisi_mahasiswa', 'url', 'max:2048'],
        ];
    }
}
