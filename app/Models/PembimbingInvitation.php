<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembimbingInvitation extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_MENUNGGU_KOORDINATOR = 'menunggu_koordinator';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'pembimbing_invitations';

    protected $fillable = [
        'tugas_akhir_id',
        'invited_by_dosen_id',
        'invited_dosen_id',
        'status',
        'catatan',
        'responded_at',
        'decided_by_user_id',
        'catatan_koordinator',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'tugas_akhir_id' => 'integer',
            'invited_by_dosen_id' => 'integer',
            'invited_dosen_id' => 'integer',
            'decided_by_user_id' => 'integer',
            'responded_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function tugasAkhir(): BelongsTo
    {
        return $this->belongsTo(TugasAkhir::class, 'tugas_akhir_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'invited_by_dosen_id');
    }

    public function invitedDosen(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'invited_dosen_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isMenungguKoordinator(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_KOORDINATOR;
    }

    public function isDiterima(): bool
    {
        return $this->status === self::STATUS_DITERIMA;
    }

    public function isDitolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }
}
