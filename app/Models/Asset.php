<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Milon\Barcode\Facades\DNS2DFacade;

class Asset extends Model
{
    // gunakan koneksi Arise yang sudah dikonfigurasi di `trace` .env / config
    protected $connection = 'arise';
    protected $table = 'assets';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'kode_bmd',
        'nomor_seri',
        'nama_asset',
        'unit_kerja_id',
        'penanggung_jawab',
        'kategori',
        'jenis',
        'tanggal_pemeliharaan',
        'periode_pemeliharaan',
        'status',
    ];

    protected $casts = [
        'tanggal_pemeliharaan' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Generate QR Code from asset data
     * 
     * @param int $size Size of QR code (default 5)
     * @return string SVG QR code image
     */
    // public function generateQRCode($size = 5)
    // {
    //     // QR code contains only asset ID for simplicity
    //     return DNS2DFacade::getBarcodeSVG((string) $this->id, 'QRCODE', $size, $size);
    // }

    /**
     * Get QR code number (formatted ID)
     * 
     * @return string
     */
    public function getQRCodeNumberAttribute()
    {
        return str_pad($this->id, 8, '0', STR_PAD_LEFT);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function assetBarang()
    {
        return $this->hasOne(AssetBarang::class, 'asset_id');
    }

    public function assetSdm()
    {
        return $this->hasOne(AssetSdm::class, 'asset_id');
    }



    // Keep CI Relations for CMDB functionality
    public function closureAncestors(): HasMany
    {
        return $this->hasMany(AssetClosure::class, 'descendant_id', 'id');
    }

    public function closureDescendants(): HasMany
    {
        return $this->hasMany(AssetClosure::class, 'ancestor_id', 'id');
    }

    public function ciRelationsSource(): HasMany
    {
        return $this->hasMany(CiRelation::class, 'source_ci_id', 'id');
    }

    public function ciRelationsTarget(): HasMany
    {
        return $this->hasMany(CiRelation::class, 'target_ci_id', 'id');
    }
}
