<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchTa extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_BUKA = 'buka';

    public const STATUS_TUTUP = 'tutup';

    public const STATUS_LIST = [
        self::STATUS_DRAFT,
        self::STATUS_BUKA,
        self::STATUS_TUTUP,
    ];

    protected $table = 'batch_ta';

    protected $fillable = [
        'nama',
        'tahun_ajaran',
        'deskripsi',
        'enroll_key',
        'status',
        'max_kuota_dospem',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'max_kuota_dospem' => 'integer',
        ];
    }

    /**
     * Koordinator TA pembuat batch ini.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Placeholder relasi F2 (BatchEnrollment):
    // public function enrollments(): HasMany { return $this->hasMany(BatchEnrollment::class, 'batch_ta_id'); }

    // Placeholder relasi F3 (TopikTa):
    // public function topikTa(): HasMany { return $this->hasMany(TopikTa::class, 'batch_ta_id'); }

    /**
     * Scope hanya batch yang sedang terbuka untuk pendaftaran/aktivitas.
     */
    public function scopeBuka(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BUKA);
    }

    /**
     * Scope urutan batch terbaru ke terlama.
     */
    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isBuka(): bool
    {
        return $this->status === self::STATUS_BUKA;
    }

    public function isTutup(): bool
    {
        return $this->status === self::STATUS_TUTUP;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_BUKA => 'Dibuka',
            self::STATUS_TUTUP => 'Ditutup',
            default => 'Draft',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_BUKA => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_TUTUP => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            default => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        };
    }

    /**
     * Akses metadata badge status Bootstrap 5 untuk konsistensi view.
     *
     * @return array{label: string, class: string, icon: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        $icon = match ($this->status) {
            self::STATUS_BUKA => 'bi-unlock-fill',
            self::STATUS_TUTUP => 'bi-lock-fill',
            default => 'bi-file-earmark-text',
        };

        return [
            'label' => $this->statusLabel(),
            'class' => $this->statusBadgeClass(),
            'icon' => $icon,
        ];
    }

    /**
     * Alias baca nama_batch -> nama untuk kompatibilitas lintas modul.
     */
    public function getNamaBatchAttribute(): string
    {
        return (string) $this->nama;
    }

    /**
     * Menghasilkan enroll key unik berformat TA<YY1><YY2>-XXXX tanpa karakter ambigu (0, O, 1, I).
     */
    public static function generateEnrollKey(?string $tahunAjaran = null): string
    {
        $yearCode = now()->format('y').now()->addYear()->format('y');

        if ($tahunAjaran && preg_match('/\b\d{2}(\d{2})\s*[\/\-]\s*\d{2}(\d{2})\b/', $tahunAjaran, $matches)) {
            $yearCode = $matches[1].$matches[2];
        }

        $prefix = "TA{$yearCode}-";
        $pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $poolMax = strlen($pool) - 1;
        $attempts = 0;

        do {
            $length = $attempts >= 20 ? 6 : 4;
            $suffix = '';

            for ($i = 0; $i < $length; $i++) {
                $suffix .= $pool[random_int(0, $poolMax)];
            }

            $candidate = $prefix.$suffix;
            $attempts++;
        } while (static::where('enroll_key', $candidate)->exists());

        return $candidate;
    }
}
