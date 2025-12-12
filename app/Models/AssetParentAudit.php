<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetParentAudit extends Model
{
    protected $connection = 'arise';
    protected $table = 'asset_parent_audit';

    public $timestamps = false; // created_at is present, we can use CREATED_AT const if desired

    protected $fillable = [
        'asset_id',
        'old_parent_id',
        'new_parent_id',
        'changed_by',
        'reason',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];
}
