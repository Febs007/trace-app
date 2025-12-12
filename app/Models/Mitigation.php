<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mitigation extends Model
{
    use HasFactory;

    protected $table = 'mitigations';

    protected $fillable = [
        'deskripsi',
        'penanggung_jawab',
        'durasi_estimasi',
        'lampiran',
    ];

    /**
     * Timestamps are enabled by default.
     */

    /**
     * Optional inverse relation: a mitigation may belong to a change management
     * if the `change_managements` table references this mitigation via `mitigasi_id`.
     */
    public function changeManagement()
    {
        return $this->hasOne(ChangeManagement::class, 'mitigasi_id');
    }
}
