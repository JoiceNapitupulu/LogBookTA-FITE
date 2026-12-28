<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TugasAkhirChangeRequest extends Model
{
    protected $fillable = ['tugas_akhir_id', 'jenis_perubahan', 'judul_lama', 'judul_baru', 'dosen_pembimbing_baru_id', 'alasan', 'status', 'persetujuan_pembimbing', 'disetujui_koordinator_id', 'diputuskan_at'];

    protected function casts(): array
    {
        return ['persetujuan_pembimbing' => 'boolean', 'diputuskan_at' => 'datetime'];
    }

    public function tugasAkhir(): BelongsTo { return $this->belongsTo(TugasAkhir::class); }
    public function pembimbingBaru(): BelongsTo { return $this->belongsTo(DosenProfile::class, 'dosen_pembimbing_baru_id'); }
    public function koordinator(): BelongsTo { return $this->belongsTo(User::class, 'disetujui_koordinator_id'); }
}
