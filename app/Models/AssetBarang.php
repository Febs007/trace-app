<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetBarang extends Model
{
    use HasFactory;

    // Data lives in the external Arise database
    protected $connection = 'arise';

    // Table that stores physical goods details
    protected $table = 'asset_barang';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'asset_id',
        'sub_kategori_id',
        'vendor_id',
        'lokasi_id',
        'nilai_perolehan',
        'tanggal_perolehan',
        'kondisi',
        'lampiran_file',
        'lampiran_link',
        'keterangan',
        'asset_parent_id',
        'is_parent',
        'is_child',
    ];

    protected $casts = [
        'tanggal_perolehan' => 'date',
        'is_parent' => 'boolean',
        'is_child' => 'boolean',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function subKategori()
    {
        return $this->belongsTo(SubKategori::class, 'sub_kategori_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    public function parent()
    {
        return $this->belongsTo(AssetBarang::class, 'asset_parent_id');
    }

    public function children()
    {
        return $this->hasMany(AssetBarang::class, 'asset_parent_id');
    }
}
