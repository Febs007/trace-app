<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;
use Illuminate\Support\Str;
use App\Models\PatchRemediation;

class PatchJobTargetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request)
    {
        $ci = $this->whenLoaded('ci') ?? $this->ci ?? null;

        $start = $this->start_time ? Carbon::parse($this->start_time) : null;
        $end = $this->end_time ? Carbon::parse($this->end_time) : null;

        $executionMinutes = ($start && $end) ? $end->diffInMinutes($start) : null;

        return [
            'id' => $this->id,
            'ci_id' => $this->ci_id,
            'ci_name' => $ci->name ?? $ci->hostname ?? null,
            'hostname' => $ci->hostname ?? null,
            'ip_address' => $ci->ip_address ?? null,
            'os_version' => $ci->os_version ?? null,
            'status' => $this->status,
            'status_label' => $this->status_label ?? $this->deriveStatusLabel($this->status),
            'status_badge_class' => $this->status_badge_class ?? $this->deriveBadgeClass($this->status),
            'start_time' => $start?->toIso8601String(),
            'start_time_display' => $start?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'end_time' => $end?->toIso8601String(),
            'end_time_display' => $end?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'execution_duration_minutes' => $executionMinutes,
            'execution_duration_display' => $this->formatted_execution_duration ?? ($executionMinutes ? $executionMinutes . 'm' : null),
            'error_code' => $this->error_code,
            'short_error' => $this->error_message ? Str::limit($this->error_message, 120) : null,
            'has_remediation' => $this->remediation?->id ? true : PatchRemediation::where('patch_job_id', $this->patch_job_id)->where('ci_id', $this->ci_id)->exists(),
            'actions' => [
                'can_start_deployment' => $this->status === 'staged',
                'can_retry' => $this->status === 'failed',
                'can_view_details' => true,
            ],
        ];
    }

    private function deriveStatusLabel($status)
    {
        return match ($status) {
            'staged' => 'Menunggu',
            'deploying' => 'Sedang Deploy',
            'awaiting_reboot' => 'Menunggu Reboot',
            'succeeded' => 'Berhasil',
            'failed' => 'Gagal',
            default => ucfirst($status ?? ''),
        };
    }

    private function deriveBadgeClass($status)
    {
        return match ($status) {
            'staged' => 'badge-secondary',
            'deploying' => 'badge-warning',
            'awaiting_reboot' => 'badge-info',
            'succeeded' => 'badge-success',
            'failed' => 'badge-danger',
            default => 'badge-secondary',
        };
    }
}
