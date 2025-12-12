<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    use HasFactory;

    protected $connection = 'arise';
    protected $table = 'lokasi';

    protected $fillable = [
        'nama',
        'latitude',
        'longitude',
        'alamat',
    ];

    public function assetBarangs()
    {
        return $this->hasMany(AssetBarang::class, 'lokasi_id');
    }
}
