<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke profil mahasiswa jika role = mahasiswa
     */
    public function mahasiswaProfile(): HasOne
    {
        return $this->hasOne(MahasiswaProfile::class, 'user_id');
    }

    /**
     * Dapatkan instance TugasAkhir AKTIF milik mahasiswa jika ada.
     * Mengambil TA yang melibatkan mahasiswa (sebagai ketua maupun anggota kelompok)
     * dengan attempt tertinggi. TA 'gagal_batch_1' tidak dipakai sebagai TA berjalan;
     * riwayatnya tetap utuh di database (audit Batch 1).
     */
    public function tugasAkhir(): ?TugasAkhir
    {
        if (! $this->isMahasiswa() || ! $this->mahasiswaProfile) {
            return null;
        }

        return TugasAkhir::melibatkan($this->mahasiswaProfile->id)
            ->aktif()
            ->orderByDesc('attempt')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * TA attempt sebelumnya yang ditolak formal (untuk banner Batch 2).
     */
    public function tugasAkhirGagal(): ?TugasAkhir
    {
        if (! $this->isMahasiswa() || ! $this->mahasiswaProfile) {
            return null;
        }

        return TugasAkhir::melibatkan($this->mahasiswaProfile->id)
            ->whereIn('fase', ['gagal_batch_1', TugasAkhir::FASE_MENGULANG])
            ->orderByDesc('attempt')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Relasi ke profil dosen.
     */
    public function dosenProfile(): HasOne
    {
        return $this->hasOne(DosenProfile::class, 'user_id');
    }

    // Role helper methods
    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function isMahasiswaTa(): bool
    {
        return $this->isMahasiswa() && ($this->mahasiswaProfile?->isEligibleTa() ?? false);
    }

    public function hasEnrolledBatch(): bool
    {
        return $this->isMahasiswa()
            && $this->mahasiswaProfile !== null
            && $this->mahasiswaProfile->batchEnrollments()->exists();
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isPembimbingOf(TugasAkhir $tugasAkhir): bool
    {
        return $this->isDosen() && ($this->dosenProfile?->isPembimbingOf($tugasAkhir) ?? false);
    }

    public function isKoordinator(): bool
    {
        return ($this->role === 'dosen' && ($this->dosenProfile?->is_koordinator_ta ?? false));
    }

    public function isTA(): bool
    {
        return $this->role === 'teaching_assistant';
    }

    public function isBaak(): bool
    {
        return $this->role === 'baak';
    }

    /**
     * Inisial 2 huruf kapital untuk fallback avatar (melewati gelar depan umum).
     */
    public function initials(): string
    {
        $cleanName = trim((string) $this->name);
        if ($cleanName === '') {
            return 'U';
        }

        $titles = ['dr', 'ir', 'prof', 'hj', 'h'];
        $parts = preg_split('/\s+/', $cleanName) ?: [];
        $filtered = [];

        foreach ($parts as $part) {
            $normalized = strtolower(rtrim($part, '.,'));
            if ($filtered === [] && in_array($normalized, $titles, true)) {
                continue;
            }
            $word = preg_replace('/[^a-zA-Z0-9]/u', '', $part) ?? '';
            if ($word !== '') {
                $filtered[] = $word;
            }
        }

        if (count($filtered) >= 2) {
            return strtoupper(substr($filtered[0], 0, 1).substr($filtered[1], 0, 1));
        }

        $single = $filtered[0] ?? $cleanName;

        return strtoupper(substr($single, 0, 2));
    }

    /**
     * URL foto profil (read-only, mendukung URL eksternal CIS maupun path lokal).
     */
    public function avatarUrl(): ?string
    {
        $path = trim((string) $this->avatar_path);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return route('profile.avatar', [
            'user' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ], false);
    }

    /**
     * Mendapatkan program studi user (mahasiswa atau dosen).
     */
    public function prodi(): ?string
    {
        if ($this->isMahasiswa()) {
            return $this->mahasiswaProfile?->prodi;
        }

        if ($this->dosenProfile) {
            return $this->dosenProfile->prodi;
        }

        return null;
    }

}
