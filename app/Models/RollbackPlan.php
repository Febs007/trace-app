<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RollbackPlan extends Model
{
    use HasFactory;

    protected $table = 'rollback_plans';

    protected $fillable = [
        'change_management_id',
        'deskripsi',
        'titik_pemulihan',
        'durasi_estimasi',
        'pic_pelaksana_name',
        'jadwal_rollback',
    ];

    protected $dates = [
        'jadwal_rollback',
        'created_at',
        'updated_at',
    ];

    /**
     * The RFC this rollback belongs to.
     */
    public function changeManagement()
    {
        return $this->belongsTo(ChangeManagement::class, 'change_management_id');
    }

    /**
     * PIC pelaksana (user with role Diskominfo)
     */
    // We store PIC display name in `pic_pelaksana_name` (no FK relation)
}
