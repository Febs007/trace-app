<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatchJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'patch_name',
        'patch_category',
        'vendor',
        'patch_version',
        'release_note',
        'target_device_group',
        'environment',
        'prerequisite_patch_id',
        'start_time',
        'end_time',
        'estimated_duration',
        'allowed_downtime',
        'estimated_downtime',
        'rollout_method',
        'batch_size',
        'auto_retry',
        'pre_patch_checklist',
        'post_patch_checklist',
        'rollback_plan',
        'additional_notes',
    ];

    protected $casts = [
        'target_device_group' => 'array',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'estimated_duration' => 'float',
        'allowed_downtime' => 'boolean',
        'auto_retry' => 'boolean',
        'batch_size' => 'integer',
    ];

    /**
     * Relationship dengan patch job targets
     */
    public function targets(): HasMany
    {
        return $this->hasMany(PatchJobTarget::class);
    }

    /**
     * Relationship dengan prerequisite patch job
     */
    public function prerequisitePatch(): BelongsTo
    {
        return $this->belongsTo(PatchJob::class, 'prerequisite_patch_id');
    }

    /**
     * Relationship dengan dependent patch jobs
     */
    public function dependentPatches(): HasMany
    {
        return $this->hasMany(PatchJob::class, 'prerequisite_patch_id');
    }

    /**
     * Scope untuk filter berdasarkan kategori
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('patch_category', $category);
    }

    /**
     * Scope untuk filter berdasarkan environment
     */
    public function scopeByEnvironment($query, $environment)
    {
        return $query->where('environment', $environment);
    }

    /**
     * Scope untuk filter berdasarkan vendor
     */
    public function scopeByVendor($query, $vendor)
    {
        return $query->where('vendor', $vendor);
    }

    /**
     * Scope untuk patch yang sedang berjalan
     */
    public function scopeActive($query)
    {
        $now = now();
        return $query->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now);
    }

    /**
     * Scope untuk patch yang akan datang
     */
    public function scopeUpcoming($query)
    {
        return $query->where('start_time', '>', now());
    }

    /**
     * Scope untuk patch yang sudah selesai
     */
    public function scopeCompleted($query)
    {
        return $query->where('end_time', '<', now());
    }

    /**
     * Get patch job status berdasarkan targets
     */
    public function getOverallStatusAttribute()
    {
        $targetCounts = $this->targets()->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        if (empty($targetCounts)) {
            return 'no_targets';
        }

        $total = array_sum($targetCounts);
        $succeeded = $targetCounts['succeeded'] ?? 0;
        $failed = $targetCounts['failed'] ?? 0;
        $deploying = $targetCounts['deploying'] ?? 0;
        $awaiting = $targetCounts['awaiting_reboot'] ?? 0;

        if ($succeeded === $total) {
            return 'completed_success';
        } elseif ($failed > 0) {
            return 'completed_with_failures';
        } elseif ($deploying > 0 || $awaiting > 0) {
            return 'in_progress';
        } else {
            return 'staged';
        }
    }

    /**
     * Get progress percentage
     */
    public function getProgressPercentageAttribute()
    {
        $totalTargets = $this->targets()->count();

        if ($totalTargets === 0) {
            return 0;
        }

        $completedTargets = $this->targets()
            ->whereIn('status', ['succeeded', 'failed'])
            ->count();

        return round(($completedTargets / $totalTargets) * 100, 2);
    }

    /**
     * Check if patch job can be started
     */
    public function canStart()
    {
        // Check if prerequisite patch is completed
        if ($this->prerequisite_patch_id) {
            $prerequisite = $this->prerequisitePatch;
            if ($prerequisite && $prerequisite->overall_status !== 'completed_success') {
                return false;
            }
        }

        // Check if start time has arrived
        return now() >= $this->start_time;
    }

    /**
     * Get duration in human readable format
     */
    public function getFormattedDurationAttribute()
    {
        if (!$this->estimated_duration) {
            return null;
        }

        $hours = floor($this->estimated_duration);
        $minutes = ($this->estimated_duration - $hours) * 60;

        if ($hours > 0) {
            return $hours . 'h ' . round($minutes) . 'm';
        } else {
            return round($minutes) . 'm';
        }
    }

    /**
     * Relationship dengan patch remediations
     */
    public function remediations(): HasMany
    {
        return $this->hasMany(PatchRemediation::class);
    }

    /**
     * Get open remediations
     */
    public function openRemediations(): HasMany
    {
        return $this->hasMany(PatchRemediation::class)->where('status', 'open');
    }

    /**
     * Get failed remediations count
     */
    public function getFailedRemediationsCountAttribute()
    {
        return $this->remediations()->whereIn('status', ['open', 'in_progress'])->count();
    }

    /**
     * Check if patch job has remediations
     */
    public function hasRemediations(): bool
    {
        return $this->remediations()->exists();
    }

    /**
     * Check if patch job has open remediations
     */
    public function hasOpenRemediations(): bool
    {
        return $this->openRemediations()->exists();
    }
}
