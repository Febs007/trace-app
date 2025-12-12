<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetSdm extends Model
{
    // Data lives in the external Arise database
    protected $connection = 'arise';

    // Table that stores SDM (people) details attached to assets
    protected $table = 'asset_sdm';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'asset_id',
        'unit_kerja_id',
        'nip',
        'jabatan',
        'sdm_parent_id',
        'catatan',
    ];

    protected $casts = [
        'asset_id' => 'integer',
        'unit_kerja_id' => 'integer',
        'sdm_parent_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation back to the main Asset record
     */
    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }
}
