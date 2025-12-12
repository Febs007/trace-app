<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class PatchRemediation extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'patch_remediations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'patch_job_id',
        'ci_id',
        'error_code',
        'error_message',
        'failed_at',
        'auto_suggestion',
        'retry_count',
        'retry_status',
        'last_retry_at',
        'status',
        'notes',
        'handled_by',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'failed_at' => 'datetime',
        'last_retry_at' => 'datetime',
        'retry_count' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Status constants
     */
    const STATUS_OPEN = 'open';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';

    /**
     * Retry Status constants
     */
    const RETRY_STATUS_PENDING = 'pending';
    const RETRY_STATUS_SUCCESS = 'success';
    const RETRY_STATUS_FAILED = 'failed';

    /**
     * Get all available statuses
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_OPEN => 'Open',
            self::STATUS_IN_PROGRESS => 'In Progress',
            self::STATUS_RESOLVED => 'Resolved',
            self::STATUS_CLOSED => 'Closed',
        ];
    }

    /**
     * Get all available retry statuses
     */
    public static function getRetryStatuses(): array
    {
        return [
            self::RETRY_STATUS_PENDING => 'Pending',
            self::RETRY_STATUS_SUCCESS => 'Success',
            self::RETRY_STATUS_FAILED => 'Failed',
        ];
    }

    /**
     * Get the patch job that owns the remediation
     */
    public function patchJob(): BelongsTo
    {
        return $this->belongsTo(PatchJob::class);
    }

    /**
     * Get the configuration item that owns the remediation
     */
    public function configurationItem(): BelongsTo
    {
        return $this->belongsTo(ConfigurationItem::class, 'ci_id');
    }

    /**
     * Get the user who is handling the remediation
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Scope a query to only include open remediations
     */
    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    /**
     * Scope a query to only include in progress remediations
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * Scope a query to only include resolved remediations
     */
    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    /**
     * Scope a query to only include closed remediations
     */
    public function scopeClosed($query)
    {
        return $query->where('status', self::STATUS_CLOSED);
    }

    /**
     * Scope a query to only include pending retry remediations
     */
    public function scopePendingRetry($query)
    {
        return $query->where('retry_status', self::RETRY_STATUS_PENDING);
    }

    /**
     * Scope a query to only include failed retry remediations
     */
    public function scopeFailedRetry($query)
    {
        return $query->where('retry_status', self::RETRY_STATUS_FAILED);
    }

    /**
     * Check if remediation is open
     */
    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * Check if remediation is in progress
     */
    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /**
     * Check if remediation is resolved
     */
    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    /**
     * Check if remediation is closed
     */
    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    /**
     * Check if retry is pending
     */
    public function isRetryPending(): bool
    {
        return $this->retry_status === self::RETRY_STATUS_PENDING;
    }

    /**
     * Check if retry was successful
     */
    public function isRetrySuccessful(): bool
    {
        return $this->retry_status === self::RETRY_STATUS_SUCCESS;
    }

    /**
     * Check if retry failed
     */
    public function isRetryFailed(): bool
    {
        return $this->retry_status === self::RETRY_STATUS_FAILED;
    }

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::getStatuses()[$this->status] ?? 'Unknown';
    }

    /**
     * Get the retry status label
     */
    public function getRetryStatusLabelAttribute(): string
    {
        return self::getRetryStatuses()[$this->retry_status] ?? 'Unknown';
    }

    /**
     * Get formatted failed at date
     */
    public function getFormattedFailedAtAttribute(): string
    {
        return $this->failed_at ? $this->failed_at->format('d/m/Y H:i') : 'N/A';
    }

    /**
     * Get formatted last retry at date
     */
    public function getFormattedLastRetryAtAttribute(): string
    {
        return $this->last_retry_at ? $this->last_retry_at->format('d/m/Y H:i') : 'N/A';
    }

    /**
     * Get time since failure
     */
    public function getTimeSinceFailureAttribute(): string
    {
        if (!$this->failed_at) {
            return 'N/A';
        }

        return $this->failed_at->diffForHumans();
    }

    /**
     * Get badge color based on status
     */
    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'danger',
            self::STATUS_IN_PROGRESS => 'warning',
            self::STATUS_RESOLVED => 'success',
            self::STATUS_CLOSED => 'secondary',
            default => 'dark',
        };
    }

    /**
     * Get badge color based on retry status
     */
    public function getRetryStatusBadgeColorAttribute(): string
    {
        return match ($this->retry_status) {
            self::RETRY_STATUS_PENDING => 'warning',
            self::RETRY_STATUS_SUCCESS => 'success',
            self::RETRY_STATUS_FAILED => 'danger',
            default => 'dark',
        };
    }

    /**
     * Increment retry count and update last retry timestamp
     */
    public function incrementRetryCount(): void
    {
        $this->increment('retry_count');
        $this->update(['last_retry_at' => now()]);
    }

    /**
     * Mark retry as successful
     */
    public function markRetrySuccessful(): void
    {
        $this->update([
            'retry_status' => self::RETRY_STATUS_SUCCESS,
            'last_retry_at' => now(),
            'status' => self::STATUS_RESOLVED,
        ]);
    }

    /**
     * Mark retry as failed
     */
    public function markRetryFailed($errorMessage = null): void
    {
        $updateData = [
            'retry_status' => self::RETRY_STATUS_FAILED,
            'status' => self::STATUS_IN_PROGRESS,
            'last_retry_at' => now(),
        ];

        if ($errorMessage) {
            $updateData['error_message'] = $errorMessage;
        }

        $this->update($updateData);
    }

    /**
     * Assign handler to remediation
     */
    public function assignHandler($userId): void
    {
        $this->update([
            'handled_by' => $userId,
            'status' => self::STATUS_IN_PROGRESS,
        ]);
    }

    /**
     * Resolve remediation
     */
    public function resolve($notes = null): void
    {
        $updateData = ['status' => self::STATUS_RESOLVED];

        if ($notes) {
            $updateData['notes'] = $notes;
        }

        $this->update($updateData);
    }

    /**
     * Close remediation
     */
    public function close($notes = null): void
    {
        $updateData = ['status' => self::STATUS_CLOSED];

        if ($notes) {
            $updateData['notes'] = $notes;
        }

        $this->update($updateData);
    }
}
