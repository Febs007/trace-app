<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatchJobTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'patch_job_id',
        'ci_id',
        'status',
        'start_time',
        'end_time',
        'error_code',
        'error_message',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'patch_job_id' => 'integer',
        'ci_id' => 'integer',
    ];

    /**
     * Relationship dengan patch job
     */
    public function patchJob(): BelongsTo
    {
        return $this->belongsTo(PatchJob::class);
    }

    /**
     * Relationship dengan CI (Configuration Item)
     * Asumsi ada model Asset atau CI yang merepresentasikan perangkat
     */
    public function ci(): BelongsTo
    {
        return $this->belongsTo(ConfigurationItem::class, 'ci_id');
    }

    /**
     * Scope untuk filter berdasarkan status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope untuk target yang sedang berjalan
     */
    public function scopeInProgress($query)
    {
        return $query->whereIn('status', ['deploying', 'awaiting_reboot']);
    }

    /**
     * Scope untuk target yang sudah selesai
     */
    public function scopeCompleted($query)
    {
        return $query->whereIn('status', ['succeeded', 'failed']);
    }

    /**
     * Scope untuk target yang berhasil
     */
    public function scopeSucceeded($query)
    {
        return $query->where('status', 'succeeded');
    }

    /**
     * Scope untuk target yang gagal
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope untuk target dalam batch tertentu
     */
    public function scopeInBatch($query, $batchNumber)
    {
        // Implementasi batch logic berdasarkan ID atau timestamp
        $batchSize = $this->patchJob->batch_size ?? 10;
        $offset = ($batchNumber - 1) * $batchSize;

        return $query->offset($offset)->limit($batchSize);
    }

    /**
     * Get execution duration in minutes
     */
    public function getExecutionDurationAttribute()
    {
        if (!$this->start_time || !$this->end_time) {
            return null;
        }

        return $this->start_time->diffInMinutes($this->end_time);
    }

    /**
     * Get formatted execution duration
     */
    public function getFormattedExecutionDurationAttribute()
    {
        if (!$this->start_time || !$this->end_time) {
            return null;
        }

        // Calculate duration in seconds for better precision
        $seconds = $this->start_time->diffInSeconds($this->end_time);

        if ($seconds < 60) {
            return $seconds . 's';
        }

        $minutes = intval(floor($seconds / 60));
        $remainingSeconds = $seconds % 60;

        if ($minutes < 60) {
            if ($remainingSeconds > 0) {
                return $minutes . 'm ' . $remainingSeconds . 's';
            }
            return $minutes . 'm';
        }

        $hours = intval(floor($minutes / 60));
        $remainingMinutes = $minutes % 60;

        if ($remainingMinutes > 0) {
            return $hours . 'h ' . $remainingMinutes . 'm';
        }
        return $hours . 'h';
    }

    /**
     * Check if target is currently running
     */
    public function isRunning()
    {
        return in_array($this->status, ['deploying', 'awaiting_reboot']);
    }

    /**
     * Check if target has completed (success or failure)
     */
    public function isCompleted()
    {
        return in_array($this->status, ['succeeded', 'failed']);
    }

    /**
     * Check if target was successful
     */
    public function isSuccessful()
    {
        return $this->status === 'succeeded';
    }

    /**
     * Check if target failed
     */
    public function isFailed()
    {
        return $this->status === 'failed';
    }

    /**
     * Mark target as started
     */
    public function markAsStarted()
    {
        $this->update([
            'status' => 'deploying',
            'start_time' => now(),
            'error_code' => null,
            'error_message' => null,
        ]);
    }
    /**
     * Mark target as awaiting reboot
     */
    public function markAsAwaitingReboot()
    {
        $this->update([
            'status' => 'awaiting_reboot'
        ]);
    }

    /**
     * Mark target as succeeded
     */
    public function markAsSucceeded()
    {
        $this->update([
            'status' => 'succeeded',
            'end_time' => now(),
            'error_code' => null,
            'error_message' => null,
        ]);
    }
    /**
     * Mark target as failed
     */
    public function markAsFailed($errorCode = null, $errorMessage = null)
    {
        $this->update([
            'status' => 'failed',
            'end_time' => now(),
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
        ]);
    }
    /**
     * Get status badge class for UI
     */
    public function getStatusBadgeClassAttribute()
    {
        return match ($this->status) {
            'staged' => 'badge-secondary',
            'deploying' => 'badge-warning',
            'awaiting_reboot' => 'badge-info',
            'succeeded' => 'badge-success',
            'failed' => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    /**
     * Get status label for UI
     */
    public function getStatusLabelAttribute()
    {
        return match ($this->status) {
            'staged' => 'Menunggu',
            'deploying' => 'Sedang Deploy',
            'awaiting_reboot' => 'Menunggu Reboot',
            'succeeded' => 'Berhasil',
            'failed' => 'Gagal',
            default => ucfirst($this->status),
        };
    }

    /**
     * Relationship dengan patch remediation
     */
    public function remediation()
    {
        return $this->hasOne(PatchRemediation::class, 'ci_id', 'ci_id')
            ->where('patch_job_id', $this->patch_job_id);
    }

    /**
     * Check if target has remediation
     */
    public function hasRemediation(): bool
    {
        return $this->remediation()->exists();
    }

    /**
     * Check if target needs remediation (failed but no remediation yet)
     */
    public function needsRemediation(): bool
    {
        return $this->isFailed() && !$this->hasRemediation();
    }

    /**
     * Model events
     */
    protected static function booted()
    {
        static::updated(function ($target) {
            // Auto-create remediation when target status changes to failed
            if ($target->isDirty('status') && $target->status === 'failed') {
                $target->autoCreateRemediation();
            }
        });
    }

    /**
     * Auto-create remediation for this failed target
     */
    public function autoCreateRemediation()
    {
        // Check if remediation already exists
        if ($this->hasRemediation()) {
            return;
        }

        // Generate auto suggestion based on error patterns
        $autoSuggestion = $this->generateAutoSuggestion();

        // Create remediation
        PatchRemediation::create([
            'patch_job_id' => $this->patch_job_id,
            'ci_id' => $this->ci_id,
            'error_code' => $this->error_code,
            'error_message' => $this->error_message,
            'failed_at' => $this->end_time ?: now(),
            'status' => 'open',
            'auto_suggestion' => $autoSuggestion,
            'retry_count' => 0,
        ]);
    }

    /**
     * Generate auto suggestion based on error patterns
     */
    private function generateAutoSuggestion()
    {
        $suggestions = [
            'ERR_ACCESS_DENIED' => 'Periksa permission administrator dan credential deployment.',
            'ERR_DISK_SPACE' => 'Bersihkan disk space atau pindahkan file ke storage lain.',
            'ERR_SERVICE_UNAVAILABLE' => 'Restart service terkait atau periksa dependency.',
            'ERR_NETWORK_TIMEOUT' => 'Periksa koneksi network dan firewall settings.',
            'ERR_FILE_LOCKED' => 'Tutup aplikasi yang menggunakan file atau restart system.',
        ];

        // Check for specific error codes
        if ($this->error_code && isset($suggestions[$this->error_code])) {
            return $suggestions[$this->error_code];
        }

        // Pattern matching in error message
        if ($this->error_message) {
            $errorLower = strtolower($this->error_message);

            if (str_contains($errorLower, 'access') || str_contains($errorLower, 'permission')) {
                return 'Periksa hak akses dan permission pada sistem target.';
            }

            if (str_contains($errorLower, 'disk') || str_contains($errorLower, 'space')) {
                return 'Periksa ketersediaan disk space dan bersihkan jika perlu.';
            }

            if (str_contains($errorLower, 'network') || str_contains($errorLower, 'timeout')) {
                return 'Periksa koneksi network dan stabilitas jaringan.';
            }

            if (str_contains($errorLower, 'service') || str_contains($errorLower, 'process')) {
                return 'Restart service terkait atau periksa proses yang berjalan.';
            }
        }

        return 'Periksa log detail dan dokumentasi patch untuk troubleshooting.';
    }
}
