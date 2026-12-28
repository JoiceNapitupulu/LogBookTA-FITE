<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchDosenQuota extends Model
{
    use HasFactory;

    protected $table = 'batch_dosen_quotas';

    protected $fillable = [
        'batch_ta_id',
        'dosen_id',
        'kuota_maks',
        'sisa_kuota',
    ];

    protected function casts(): array
    {
        return [
            'batch_ta_id' => 'integer',
            'dosen_id' => 'integer',
            'kuota_maks' => 'integer',
            'sisa_kuota' => 'integer',
        ];
    }

    public function batchTa(): BelongsTo
    {
        return $this->belongsTo(BatchTa::class, 'batch_ta_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenProfile::class, 'dosen_id');
    }

    public function terpakai(): int
    {
        return max(0, (int) $this->kuota_maks - (int) $this->sisa_kuota);
    }
}
