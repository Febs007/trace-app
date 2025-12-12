<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetRisk extends Model
{

    protected $connection = 'arise';
    protected $table = 'risiko_penilaian';
    protected $fillable = [
        'asset_id',
        'jenis',
        'kejadian',
        'penyebab',
        'kategori_risiko_id',
        'area_dampak_id',
        'level_dampak_id',
        'level_kemungkinan_id',
        'nilai_resiko',
        'label_klasifikasi',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    /**
     * Konstanta jenis
     */
    const JENIS_POSITIF = 'positif';
    const JENIS_NEGATIF = 'negatif';

    /**
     * Relasi ke Asset
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * Relasi ke KategoriRisiko
     */
    // public function kategori(): BelongsTo
    // {
    //     return $this->belongsTo(KategoriRisiko::class, 'kategori_risiko_id');
    // }

    // /**
    //  * Relasi ke AreaDampakRisiko
    //  */
    // public function areaDampak(): BelongsTo
    // {
    //     return $this->belongsTo(AreaDampakRisiko::class, 'area_dampak_id');
    // }

    // /**
    //  * Relasi ke User (Created By)
    //  */
    // public function creator(): BelongsTo
    // {
    //     return $this->belongsTo(User::class, 'created_by');
    // }

    // /**
    //  * Relasi ke User (Updated By)
    //  */
    // public function updater(): BelongsTo
    // {
    //     return $this->belongsTo(User::class, 'updated_by');
    // }

    /**
     * Scope untuk filter berdasarkan jenis risiko
     */
    public function scopeOfJenis($query, string $jenis)
    {
        return $query->where('jenis', $jenis);
    }

    /**
     * Accessor untuk mendapatkan label jenis
     */
    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            self::JENIS_POSITIF => 'Positif (Peluang)',
            self::JENIS_NEGATIF => 'Negatif (Ancaman)',
            default => 'Tidak Terdefinisi',
        };
    }
}
