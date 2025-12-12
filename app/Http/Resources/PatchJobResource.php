<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PatchJobResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request)
    {
        $start = $this->start_time ? $this->start_time->format('Y-m-d\TH:i:s') : null;
        $end = $this->end_time ? $this->end_time->format('Y-m-d\TH:i:s') : null;

        // Determine status safely from model attribute if available, otherwise derive from timestamps
        $status = null;
        if (isset($this->resource->status)) {
            $status = $this->resource->status;
        } else {
            if ($this->start_time && $this->start_time > now()) {
                $status = 'upcoming';
            } elseif ($this->end_time && $this->end_time < now()) {
                $status = 'completed';
            } else {
                $status = 'active';
            }
        }

        return [
            'id' => $this->id,
            'patch_name' => $this->patch_name,
            'patch_version' => $this->patch_version,
            'vendor' => ucfirst($this->vendor),
            'environment' => $this->environment,
            'patch_category' => $this->patch_category,
            'targets_count' => $this->when(isset($this->targets_count), $this->targets_count, $this->targets()->count()),
            'start_time' => $start,
            'end_time' => $end,
            // Display format for mobile: e.g. "23 Nov 2025 10.00"
            'start_time_display' => $this->start_time ? $this->start_time->format('d M Y H.i') : null,
            'end_time_display' => $this->end_time ? $this->end_time->format('d M Y H.i') : null,
            'status' => $status,
            'rollout_method' => $this->rollout_method,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
        ];
    }
}
