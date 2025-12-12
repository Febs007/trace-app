<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfigurationItem extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'configuration_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'asset_id',
        'dinas_id',
        'status',
        'name',
        'hostname',
        'ip_address',
        'mac_address',
        'os_type',
        'os_version',
        'cpu',
        'ram_gb',
        'storage_gb',
        'notes',
        'maintenance_period',
        'maintenance_date',
        'is_parent',
        'is_child',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'ram_gb' => 'integer',
        'storage_gb' => 'integer',
        'maintenance_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_parent' => 'boolean',
        'is_child' => 'boolean',
    ];

    /**
     * Status constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_STANDBY = 'standby';
    const STATUS_RETIRED = 'retired';
    const STATUS_MAINTENANCE = 'maintenance';

    /**
     * Get all available statuses
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_STANDBY => 'Standby',
            self::STATUS_RETIRED => 'Retired',
            self::STATUS_MAINTENANCE => 'Maintenance',
        ];
    }

    /**
     * Get current status (considering maintenance date or manual status)
     */
    public function getCurrentStatusAttribute(): string
    {
        // If status is already maintenance, return it
        if ($this->status === self::STATUS_MAINTENANCE) {
            return self::STATUS_MAINTENANCE;
        }

        // Check if scheduled maintenance is today
        if ($this->maintenance_date && $this->maintenance_date->isToday()) {
            return self::STATUS_MAINTENANCE;
        }

        return $this->status;
    }
    /**
     * Get current status label
     */
    public function getCurrentStatusLabelAttribute(): string
    {
        return match ($this->current_status) {
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_STANDBY => 'Standby',
            self::STATUS_RETIRED => 'Retired',
            self::STATUS_MAINTENANCE => 'Maintenance',
            default => 'Unknown',
        };
    }

    /**
     * Check if maintenance can be started (not already in maintenance)
     */
    public function canStartMaintenance(): bool
    {
        return $this->status !== self::STATUS_MAINTENANCE;
    }

    /**
     * Check if should show maintenance button
     */
    public function shouldShowMaintenanceButton(): bool
    {
        // Show if scheduled maintenance is today OR already in maintenance status
        return ($this->maintenance_date && $this->maintenance_date->isToday()) ||
            ($this->status === self::STATUS_MAINTENANCE);
    }
    /**
     * OS Type constants
     */

    const OS_TYPE_WINDOWS = 'windows';
    const OS_TYPE_LINUX = 'linux';
    const OS_TYPE_OTHER = 'other';

    /**
     * Get all available OS types
     */
    public static function getOsTypes(): array
    {
        return [
            self::OS_TYPE_WINDOWS => 'Windows',
            self::OS_TYPE_LINUX => 'Linux',
            self::OS_TYPE_OTHER => 'Other',
        ];
    }

    /**
     * Get the user who created this configuration item
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this configuration item
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope a query to only include active configuration items
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include standby configuration items
     */
    public function scopeStandby($query)
    {
        return $query->where('status', self::STATUS_STANDBY);
    }

    /**
     * Scope a query to only include retired configuration items
     */
    public function scopeRetired($query)
    {
        return $query->where('status', self::STATUS_RETIRED);
    }

    /**
     * Scope a query to filter by asset ID
     */
    public function scopeByAsset($query, $assetId)
    {
        return $query->where('asset_id', $assetId);
    }

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::getStatuses()[$this->status] ?? 'Unknown';
    }

    /**
     * Check if configuration item is active
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if configuration item is standby
     */
    public function isStandby(): bool
    {
        return $this->status === self::STATUS_STANDBY;
    }

    /**
     * Check if configuration item is retired
     */
    public function isRetired(): bool
    {
        return $this->status === self::STATUS_RETIRED;
    }

    /**
     * Get formatted RAM size
     */
    public function getFormattedRamAttribute(): string
    {
        return $this->ram_gb ? $this->ram_gb . ' GB' : 'N/A';
    }

    /**
     * Get formatted storage size
     */
    public function getFormattedStorageAttribute(): string
    {
        return $this->storage_gb ? $this->storage_gb . ' GB' : 'N/A';
    }

    /**
     * Get technical specifications summary
     */
    public function getTechSpecsAttribute(): array
    {
        return [
            'cpu' => $this->cpu ?? 'N/A',
            'ram' => $this->formatted_ram,
            'storage' => $this->formatted_storage,
            'os' => $this->os_version ?? 'N/A',
        ];
    }

    /**
     * Get the asset from Arise database
     */
    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    /**
     * Get the dinas from Arise database
     */
    public function dinas()
    {
        return $this->belongsTo(Dinas::class, 'dinas_id');
    }


    /**
     * Get parent CI relations (where this CI is target)
     */
    public function parentRelations()
    {
        return $this->hasMany(CiRelation::class, 'target_ci_id')->where('target_ci_type', 'configuration_item');
    }

    /**
     * Get child CI relations (where this CI is source)
     */
    public function childRelations()
    {
        return $this->hasMany(CiRelation::class, 'source_ci_id')->where('source_ci_type', 'configuration_item');
    }

    /**
     * Get parent CIs through relations
     */
    public function parents()
    {
        return $this->belongsToMany(
            ConfigurationItem::class,
            'ci_relation',
            'target_ci_id',
            'source_ci_id'
        )->wherePivot('target_ci_type', 'configuration_item')
            ->wherePivot('source_ci_type', 'configuration_item')
            ->withPivot('relation_type');
    }

    /**
     * Get child CIs through relations
     */
    public function children()
    {
        return $this->belongsToMany(
            ConfigurationItem::class,
            'ci_relation',
            'source_ci_id',
            'target_ci_id'
        )->wherePivot('source_ci_type', 'configuration_item')
            ->wherePivot('target_ci_type', 'configuration_item')
            ->withPivot('relation_type');
    }

    /**
     * Relationship dengan patch job targets
     */
    public function patchTargets()
    {
        return $this->hasMany(PatchJobTarget::class, 'ci_id');
    }

    /**
     * Relationship dengan patch remediations
     */
    public function patchRemediations()
    {
        return $this->hasMany(PatchRemediation::class, 'ci_id');
    }

    /**
     * Get active patch remediations
     */
    public function activePatchRemediations()
    {
        return $this->hasMany(PatchRemediation::class, 'ci_id')
            ->whereIn('status', ['open', 'in_progress']);
    }

    /**
     * Check if CI has active patch remediations
     */
    public function hasActivePatchRemediations(): bool
    {
        return $this->activePatchRemediations()->exists();
    }

    /**
     * Get patch remediation count
     */
    public function getPatchRemediationCountAttribute()
    {
        return $this->patchRemediations()->count();
    }

    /**
     * Get active patch remediation count
     */
    public function getActivePatchRemediationCountAttribute()
    {
        return $this->activePatchRemediations()->count();
    }

    /**
     * Relationship dengan maintenance records
     */
    public function maintenances()
    {
        return $this->hasMany(ConfigurationItemMaintenance::class);
    }

    /**
     * Get the latest maintenance record
     */
    public function latestMaintenance()
    {
        return $this->hasOne(ConfigurationItemMaintenance::class)->latestOfMany('start_time');
    }

    /**
     * Get ongoing maintenance records
     */
    public function ongoingMaintenances()
    {
        return $this->hasMany(ConfigurationItemMaintenance::class)
            ->whereNull('end_time')
            ->where('start_time', '<=', now());
    }

    /**
     * Check if CI is currently under maintenance
     */
    public function isUnderMaintenance(): bool
    {
        return $this->ongoingMaintenances()->exists();
    }

    /**
     * Maintenance period constants
     */
    const MAINTENANCE_PERIOD_WEEKLY = 'weekly';
    const MAINTENANCE_PERIOD_MONTHLY = 'monthly';

    /**
     * Get all available maintenance periods
     */
    public static function getMaintenancePeriods(): array
    {
        return [
            self::MAINTENANCE_PERIOD_WEEKLY => 'Mingguan',
            self::MAINTENANCE_PERIOD_MONTHLY => 'Bulanan',
        ];
    }

    /**
     * Get next maintenance date based on maintenance_period
     */
    public function getNextMaintenanceDateAttribute()
    {
        if (!$this->maintenance_date || !$this->maintenance_period) {
            return null;
        }

        return match ($this->maintenance_period) {
            self::MAINTENANCE_PERIOD_WEEKLY => $this->maintenance_date->addWeeks(1),
            self::MAINTENANCE_PERIOD_MONTHLY => $this->maintenance_date->addMonths(1),
            default => null,
        };
    }

    /**
     * Get maintenance period label
     */
    public function getMaintenancePeriodLabelAttribute(): string
    {
        return self::getMaintenancePeriods()[$this->maintenance_period] ?? '-';
    }
    /**
     * Check if maintenance is overdue
     */
    public function isMaintenanceOverdue(): bool
    {
        $nextMaintenance = $this->next_maintenance_date;
        return $nextMaintenance && $nextMaintenance->isPast();
    }
}
