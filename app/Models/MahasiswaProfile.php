<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class MahasiswaProfile extends Model
{
    use HasFactory;

    protected $table = 'mahasiswa_profiles';

    protected $fillable = [
        'user_id',
        'nim',
        'prodi',
        'angkatan',
        'is_ta',
    ];

    protected function casts(): array
    {
        return [
            'is_ta' => 'boolean',
            'angkatan' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function batchEnrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class, 'mahasiswa_id');
    }

    public function batchTa(): BelongsToMany
    {
        return $this->belongsToMany(
            BatchTa::class,
            'batch_enrollments',
            'mahasiswa_id',
            'batch_ta_id'
        )->withPivot('enrolled_at')->withTimestamps();
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(ProposalTa::class, 'mahasiswa_id');
    }

    /**
     * Relasi ke keanggotaan kelompok Tugas Akhir (pivot).
     * Mulai Batch 2 satu mahasiswa dapat punya lebih dari satu baris (satu per attempt).
     */
    public function anggotaTugasAkhir(): HasOne
    {
        return $this->hasOne(AnggotaTugasAkhir::class, 'mahasiswa_id')->latestOfMany();
    }

    /**
     * Alias relasi keanggotaan kelompok
     */
    public function keanggotaan(): HasOne
    {
        return $this->hasOne(AnggotaTugasAkhir::class, 'mahasiswa_id')->latestOfMany();
    }

    /**
     * Relasi ke TugasAkhir melalui tabel pivot anggota_tugas_akhir
     */
    public function tugasAkhirKelompok(): BelongsToMany
    {
        return $this->belongsToMany(
            TugasAkhir::class,
            'anggota_tugas_akhir',
            'mahasiswa_id',
            'tugas_akhir_id'
        )->withTimestamps();
    }

    /**
     * Relasi langsung legacy berdasarkan kolom mahasiswa_id di tabel tugas_akhir.
     * Hanya TA aktif dengan attempt tertinggi.
     */
    public function tugasAkhirDirect(): HasOne
    {
        return $this->hasOne(TugasAkhir::class, 'mahasiswa_id')
            ->aktif()
            ->orderByDesc('attempt')
            ->orderByDesc('id');
    }

    /**
     * Relasi tugas akhir mahasiswa melalui tabel pivot anggota_tugas_akhir.
     * Hanya TA aktif dengan attempt tertinggi.
     */
    public function tugasAkhir(): HasOneThrough
    {
        return $this->hasOneThrough(
            TugasAkhir::class,
            AnggotaTugasAkhir::class,
            'mahasiswa_id',
            'id',
            'id',
            'tugas_akhir_id'
        )->aktif()
            ->orderByDesc('tugas_akhir.attempt')
            ->orderByDesc('tugas_akhir.id');
    }

    /**
     * Scope mahasiswa yang eligible untuk dimasukkan ke kelompok TA
     * (is_ta = true dan belum menjadi anggota TA yang masih aktif).
     * Mahasiswa yang TA-nya 'gagal_batch_1' boleh dipilih lagi untuk Batch 2.
     */
    public function scopeEligibleAnggotaTa($query, ?string $prodi = null)
    {
        $q = $query->where('is_ta', true)
            ->whereDoesntHave('anggotaTugasAkhir', function ($a) {
                $a->whereHas('tugasAkhir', fn ($t) => $t->aktif());
            });

        if ($prodi) {
            $q->where('prodi', $prodi);
        }

        return $q;
    }
}
