<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;

    protected $connection = 'arise';

    protected $table = 'vendor';

    protected $fillable = [
        'nama',
    ];

    public function assetBarangs()
    {
        return $this->hasMany(AssetBarang::class, 'vendor_id');
    }

    // public function maintenanceBarangs()
    // {
    //     return $this->hasMany(MaintenanceBarang::class, 'vendor_id');
    // }
}
