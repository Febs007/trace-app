<?php

namespace App\Http\Controllers;

use App\Models\PatchJob;
use App\Models\PatchJobTarget;
use App\Models\ConfigurationItem;
use App\Models\PatchRemediation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class PatchJobTargetController extends Controller
{
    /**
     * Display targets for a specific patch job
     */
    public function index(PatchJob $patchJob, Request $request)
    {
        $query = $patchJob->targets()->with('ci');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->whereHas('ci', function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->search . '%')
                    ->orWhere('ip_address', 'LIKE', '%' . $request->search . '%');
            });
        }

        $targets = $query->orderBy('created_at', 'asc')->paginate(20);

        return view('patch-management.targets.index', compact('patchJob', 'targets'));
    }

    /**
     * Show detailed target information
     */
    public function show(PatchJob $patchJob, PatchJobTarget $target)
    {
        $target->load('ci');

        // Get target history/logs (if you have logging)
        $logs = []; // This would be populated from your logging system

        return view('patch-management.targets.show', compact('patchJob', 'target', 'logs'));
    }

    /**
     * Update target status manually
     */
    public function updateStatus(Request $request, PatchJob $patchJob, PatchJobTarget $target)
    {
        $validated = $request->validate([
            'status' => 'required|in:staged,deploying,awaiting_reboot,succeeded,failed',
            'error_code' => 'nullable|string|max:50',
            'error_message' => 'nullable|string|max:500',
        ]);

        $target->update([
            'status' => $validated['status'],
            'error_code' => $validated['error_code'] ?? null,
            'error_message' => $validated['error_message'] ?? null,
            'end_time' => in_array($validated['status'], ['succeeded', 'failed']) ? now() : $target->end_time,
            'start_time' => $validated['status'] === 'deploying' && !$target->start_time ? now() : $target->start_time,
        ]);

        // Auto-create remediation if status is failed
        if ($validated['status'] === 'failed') {
            $this->autoCreateRemediationForTarget(
                $patchJob,
                $target,
                $validated['error_code'],
                $validated['error_message']
            );
        }

        if ($request->expectsJson()) {
            $message = $validated['status'] === 'failed'
                ? 'Status target berhasil diperbarui dan remediasi otomatis telah dibuat.'
                : 'Status target berhasil diperbarui.';

            return response()->json([
                'success' => true,
                'message' => $message,
                'target' => $target->fresh()->load('ci'),
            ]);
        }

        $message = $validated['status'] === 'failed'
            ? 'Status target berhasil diperbarui dan remediasi otomatis telah dibuat.'
            : 'Status target berhasil diperbarui.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Retry failed target
     */
    public function retry(PatchJob $patchJob, PatchJobTarget $target)
    {
        if ($target->status !== 'failed') {
            return redirect()->back()->with('error', 'Hanya target yang gagal yang dapat dicoba ulang.');
        }

        $target->update([
            'status' => 'staged',
            'start_time' => null,
            'end_time' => null,
            'error_code' => null,
            'error_message' => null,
        ]);

        return redirect()->back()->with('success', 'Target akan dicoba ulang.');
    }

    /**
     * Start deployment for specific target
     */
    public function startDeployment(PatchJob $patchJob, PatchJobTarget $target)
    {
        if ($target->status !== 'staged') {
            return redirect()->back()->with('error', 'Target tidak dalam status yang tepat untuk dimulai.');
        }

        $target->markAsStarted();

        return redirect()->back()->with('success', 'Deployment untuk target telah dimulai.');
    }

    /**
     * Mark target as awaiting reboot
     */
    public function markAwaitingReboot(PatchJob $patchJob, PatchJobTarget $target)
    {
        if ($target->status !== 'deploying') {
            return redirect()->back()->with('error', 'Target tidak dalam status yang tepat.');
        }

        $target->markAsAwaitingReboot();

        return redirect()->back()->with('success', 'Target ditandai menunggu reboot.');
    }

    /**
     * Mark target as succeeded
     */
    public function markSucceeded(PatchJob $patchJob, PatchJobTarget $target)
    {
        if (!in_array($target->status, ['deploying', 'awaiting_reboot'])) {
            return redirect()->back()->with('error', 'Target tidak dalam status yang tepat.');
        }

        $target->markAsSucceeded();

        return redirect()->back()->with('success', 'Target ditandai berhasil.');
    }

    /**
     * Mark target as failed and auto-create remediation
     */
    public function markFailed(Request $request, PatchJob $patchJob, PatchJobTarget $target)
    {
        $validated = $request->validate([
            'error_code' => 'nullable|string|max:50',
            'error_message' => 'required|string|max:500',
        ]);

        if (!in_array($target->status, ['deploying', 'awaiting_reboot'])) {
            return redirect()->back()->with('error', 'Target tidak dalam status yang tepat.');
        }

        // Mark target as failed
        $target->markAsFailed($validated['error_code'], $validated['error_message']);

        // Auto-create remediation
        $this->autoCreateRemediationForTarget($patchJob, $target, $validated['error_code'], $validated['error_message']);

        return redirect()->back()->with('success', 'Target ditandai gagal dan remediasi otomatis telah dibuat.');
    }

    /**
     * Get targets status for AJAX updates
     */
    public function getStatus(PatchJob $patchJob)
    {
        $targets = $patchJob->targets()
            ->with('ci')
            ->get()
            ->map(function ($target) {
                return [
                    'id' => $target->id,
                    'ci_name' => $target->ci->name,
                    'status' => $target->status,
                    'status_label' => $target->status_label,
                    'status_badge_class' => $target->status_badge_class,
                    'start_time' => $target->start_time?->format('Y-m-d H:i:s'),
                    'end_time' => $target->end_time?->format('Y-m-d H:i:s'),
                    'execution_duration' => $target->formatted_execution_duration,
                    'error_message' => $target->error_message,
                ];
            });

        $stats = [
            'total' => $patchJob->targets->count(),
            'staged' => $patchJob->targets->where('status', 'staged')->count(),
            'deploying' => $patchJob->targets->where('status', 'deploying')->count(),
            'awaiting_reboot' => $patchJob->targets->where('status', 'awaiting_reboot')->count(),
            'succeeded' => $patchJob->targets->where('status', 'succeeded')->count(),
            'failed' => $patchJob->targets->where('status', 'failed')->count(),
            'progress_percentage' => $patchJob->progress_percentage,
        ];

        return response()->json([
            'targets' => $targets,
            'stats' => $stats,
            'overall_status' => $patchJob->overall_status,
        ]);
    }

    /**
     * Start next batch of deployments
     */
    public function startNextBatch(PatchJob $patchJob)
    {
        if ($patchJob->rollout_method !== 'staged') {
            return redirect()->back()->with('error', 'Patch job ini tidak menggunakan staged rollout.');
        }

        $batchSize = $patchJob->batch_size ?? 1;
        $stagedTargets = $patchJob->targets()->where('status', 'staged')->limit($batchSize)->get();

        if ($stagedTargets->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada target yang menunggu untuk di-deploy.');
        }

        foreach ($stagedTargets as $target) {
            $target->markAsStarted();
        }

        return redirect()->back()->with('success', "Batch selanjutnya ({$stagedTargets->count()} target) telah dimulai.");
    }



    /**
     * Auto-create remediation for failed target
     */
    private function autoCreateRemediationForTarget(PatchJob $patchJob, PatchJobTarget $target, $errorCode = null, $errorMessage = null)
    {
        // Check if remediation already exists
        $existingRemediation = PatchRemediation::where('patch_job_id', $patchJob->id)
            ->where('ci_id', $target->ci_id)
            ->first();

        if ($existingRemediation) {
            return $existingRemediation; // Already exists
        }

        // Generate auto suggestion based on error patterns
        $autoSuggestion = $this->generateAutoSuggestion($errorCode, $errorMessage);

        // Create remediation
        $remediation = PatchRemediation::create([
            'patch_job_id' => $patchJob->id,
            'ci_id' => $target->ci_id,
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
            'failed_at' => now(),
            'status' => 'open',
            'auto_suggestion' => $autoSuggestion,
            'retry_count' => 0,
        ]);

        return $remediation;
    }

    /**
     * Generate auto suggestion based on error patterns
     */
    private function generateAutoSuggestion($errorCode, $errorMessage)
    {
        $suggestions = [
            'ERR_ACCESS_DENIED' => 'Periksa permission administrator dan credential deployment.',
            'ERR_DISK_SPACE' => 'Bersihkan disk space atau pindahkan file ke storage lain.',
            'ERR_SERVICE_UNAVAILABLE' => 'Restart service terkait atau periksa dependency.',
            'ERR_NETWORK_TIMEOUT' => 'Periksa koneksi network dan firewall settings.',
            'ERR_FILE_LOCKED' => 'Tutup aplikasi yang menggunakan file atau restart system.',
        ];

        // Check for specific error codes
        if ($errorCode && isset($suggestions[$errorCode])) {
            return $suggestions[$errorCode];
        }

        // Pattern matching in error message
        $errorLower = strtolower($errorMessage);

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

        return 'Periksa log detail dan dokumentasi patch untuk troubleshooting.';
    }

    /**
     * Bulk update target status
     */
    public function bulkUpdateStatus(Request $request, PatchJob $patchJob)
    {
        $validated = $request->validate([
            'target_ids' => 'required|array|min:1',
            'target_ids.*' => 'exists:patch_job_targets,id',
            'status' => 'required|in:staged,deploying,awaiting_reboot,succeeded,failed',
            'error_code' => 'nullable|string|max:50',
            'error_message' => 'nullable|string|max:500',
        ]);

        $targets = PatchJobTarget::whereIn('id', $validated['target_ids'])
            ->where('patch_job_id', $patchJob->id)
            ->get();

        $updated = 0;
        $remediationsCreated = 0;

        foreach ($targets as $target) {
            $updateData = [
                'status' => $validated['status'],
                'error_code' => $validated['error_code'] ?? null,
                'error_message' => $validated['error_message'] ?? null,
            ];

            if (in_array($validated['status'], ['succeeded', 'failed']) && !$target->end_time) {
                $updateData['end_time'] = now();
            }

            if ($validated['status'] === 'deploying' && !$target->start_time) {
                $updateData['start_time'] = now();
            }

            $target->update($updateData);
            $updated++;

            // Auto-create remediation if status is failed
            if ($validated['status'] === 'failed') {
                $this->autoCreateRemediationForTarget(
                    $patchJob,
                    $target,
                    $validated['error_code'],
                    $validated['error_message']
                );
                $remediationsCreated++;
            }
        }

        $message = "$updated target berhasil diperbarui.";
        if ($remediationsCreated > 0) {
            $message .= " $remediationsCreated remediasi otomatis telah dibuat.";
        }

        return redirect()->back()->with('success', $message);
    }
}
