<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetClosure extends Model
{
    protected $connection = 'arise';
    protected $table = 'asset_closure';

    // composite primary (ancestor_id, descendant_id) — Eloquent doesn't support composite PKs directly
    public $incrementing = false;
    public $timestamps = true;

    protected $fillable = [
        'ancestor_id',
        'descendant_id',
        'depth',
    ];

    protected $casts = [
        'depth' => 'integer',
    ];

    public function ancestor(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'ancestor_id');
    }

    public function descendant(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'descendant_id');
    }
}
