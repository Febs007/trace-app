<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dinas extends Model
{
    // This model maps to the 'dinas' table in the external Arise database
    protected $connection = 'arise';

    // If your table name is different, set protected $table = '...';
    protected $table = 'dinas';

    protected $fillable = [
        'nama', // adjust column names to your actual schema (nama/name)
        'kode',
    ];

    public $timestamps = false;

    public function users()
    {
        return $this->hasMany(User::class, 'dinas_id');
    }
}
