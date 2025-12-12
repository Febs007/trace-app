<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfigurationItemMaintenance extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'configuration_item_maintenance';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'configuration_item_id',
        'start_time',
        'end_time',
        'notes',
        'type_maintenance',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the configuration item that this maintenance belongs to
     */
    public function configurationItem(): BelongsTo
    {
        return $this->belongsTo(ConfigurationItem::class);
    }

    /**
     * Scope a query to only include ongoing maintenance
     */
    public function scopeOngoing($query)
    {
        return $query->whereNull('end_time')
            ->where('start_time', '<=', now());
    }

    /**
     * Scope a query to only include completed maintenance
     */
    public function scopeCompleted($query)
    {
        return $query->whereNotNull('end_time');
    }

    /**
     * Scope a query to only include scheduled maintenance
     */
    public function scopeScheduled($query)
    {
        return $query->whereNull('end_time')
            ->where('start_time', '>', now());
    }

    /**
     * Scope a query to filter by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_time', [$startDate, $endDate])
                ->orWhereBetween('end_time', [$startDate, $endDate])
                ->orWhere(function ($subQ) use ($startDate, $endDate) {
                    $subQ->where('start_time', '<=', $startDate)
                        ->where(function ($endQ) use ($endDate) {
                            $endQ->where('end_time', '>=', $endDate)
                                ->orWhereNull('end_time');
                        });
                });
        });
    }

    /**
     * Check if maintenance is currently ongoing
     */
    public function isOngoing(): bool
    {
        return is_null($this->end_time) && $this->start_time <= now();
    }

    /**
     * Check if maintenance is completed
     */
    public function isCompleted(): bool
    {
        return !is_null($this->end_time);
    }

    /**
     * Check if maintenance is scheduled (future)
     */
    public function isScheduled(): bool
    {
        return is_null($this->end_time) && $this->start_time > now();
    }

    /**
     * Get maintenance duration in minutes
     */
    public function getDurationAttribute()
    {
        if (!$this->end_time) {
            return null;
        }

        return $this->start_time->diffInMinutes($this->end_time);
    }

    /**
     * Get formatted duration
     */
    public function getFormattedDurationAttribute(): string
    {
        $duration = $this->duration;

        if (!$duration) {
            return 'Ongoing';
        }

        $hours = intval($duration / 60);
        $minutes = $duration % 60;

        if ($hours > 0) {
            return sprintf('%d jam %d menit', $hours, $minutes);
        }

        return sprintf('%d menit', $minutes);
    }

    /**
     * Get maintenance status
     */
    public function getStatusAttribute(): string
    {
        if ($this->isCompleted()) {
            return 'completed';
        }

        if ($this->isOngoing()) {
            return 'ongoing';
        }

        return 'scheduled';
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'Selesai',
            'ongoing' => 'Sedang Berlangsung',
            'scheduled' => 'Terjadwal',
            default => 'Unknown',
        };
    }

    /**
     * Mark maintenance as completed
     */
    public function markAsCompleted(?string $notes = null): bool
    {
        $this->end_time = now();

        if ($notes) {
            $this->notes = $this->notes ? $this->notes . "\n\n" . $notes : $notes;
        }

        return $this->save();
    }
}
