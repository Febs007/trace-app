<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubKategori extends Model
{
    use HasFactory;

    protected $connection = 'arise';
    protected $table = 'sub_kategori';

    protected $fillable = [
        'nama',
    ];

    public function assetBarangs()
    {
        return $this->hasMany(AssetBarang::class, 'sub_kategori_id');
    }
}
