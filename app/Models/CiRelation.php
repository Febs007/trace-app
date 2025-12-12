<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CiRelation extends Model
{
    protected $table = 'ci_relation';

    protected $fillable = [
        'source_ci_id',
        'source_ci_type',
        'target_ci_id',
        'target_ci_type',
        'relation_type',
        'metadata',
        'status',
        'created_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation type constants
     */
    const TYPE_CONTAINS = 'contains';
    const TYPE_DEPENDS_ON = 'depends_on';
    const TYPE_CONNECTS_TO = 'connects_to';
    const TYPE_INSTALLED_ON = 'installed_on';

    /**
     * Get all available relation types
     */
    public static function getRelationTypes(): array
    {
        return [
            self::TYPE_CONTAINS => 'Contains',
            self::TYPE_DEPENDS_ON => 'Depends On',
            self::TYPE_CONNECTS_TO => 'Connects To',
            self::TYPE_INSTALLED_ON => 'Installed On',
        ];
    }

    /**
     * Get the source configuration item
     */
    public function sourceCi(): BelongsTo
    {
        return $this->belongsTo(ConfigurationItem::class, 'source_ci_id');
    }

    /**
     * Get the target configuration item
     */
    public function targetCi(): BelongsTo
    {
        return $this->belongsTo(ConfigurationItem::class, 'target_ci_id');
    }

    /**
     * Get the user who created this relation
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
