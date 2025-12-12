<?php

namespace App\Http\Controllers;

use App\Models\PatchJob;
use App\Models\PatchJobTarget;
use App\Models\ConfigurationItem;
use App\Models\PatchRemediation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class PatchJobController extends Controller
{
    /**
     * Display a listing of patch jobs.
     */
    public function index(Request $request)
    {
        $query = PatchJob::with(['targets', 'prerequisitePatch']);

        // Apply filters
        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        if ($request->filled('environment')) {
            $query->byEnvironment($request->environment);
        }

        if ($request->filled('vendor')) {
            $query->byVendor($request->vendor);
        }

        if ($request->filled('status')) {
            switch ($request->status) {
                case 'active':
                    $query->active();
                    break;
                case 'upcoming':
                    $query->upcoming();
                    break;
                case 'completed':
                    $query->completed();
                    break;
            }
        }

        if ($request->filled('search')) {
            $query->where('patch_name', 'LIKE', '%' . $request->search . '%');
        }

        $patchJobs = $query->orderBy('start_time', 'desc')->paginate(15);

        // Get statistics
        $stats = [
            'total' => PatchJob::count(),
            'active' => PatchJob::active()->count(),
            'upcoming' => PatchJob::upcoming()->count(),
            'completed' => PatchJob::completed()->count(),
            'security_patches' => PatchJob::byCategory('security')->count(),
        ];

        return view('patch-management.index', compact('patchJobs', 'stats'));
    }

    /**
     * Show the form for creating a new patch job.
     */
    public function create()
    {
        $prerequisitePatches = PatchJob::where('end_time', '<', now())
            ->orderBy('created_at', 'desc')
            ->get(['id', 'patch_name']);

        // Get asset IDs with kategori 'ti' from arise database
        $tiAssetIds = DB::connection('arise')
            ->table('assets')
            ->where('kategori', 'ti')
            ->pluck('id')
            ->toArray();

        // Get configuration items that have asset_id in the TI assets
        $configurationItems = ConfigurationItem::active()
            ->whereIn('asset_id', $tiAssetIds)
            ->get(['id', 'name', 'hostname', 'ip_address', 'os_version']);

        return view('patch-management.create', compact('prerequisitePatches', 'configurationItems'));
    }

    /**
     * Store a newly created patch job.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patch_name' => 'required|string|max:255',
            'patch_category' => 'required|in:security,critical,feature',
            'vendor' => 'required|in:windows,linux,third_party',
            'patch_version' => 'nullable|string|max:100',
            'release_note' => 'nullable|string',
            'target_device_group' => 'nullable|array',
            'environment' => 'required|in:production,testing,staging',
            'prerequisite_patch_id' => 'nullable|exists:patch_jobs,id',
            'start_time' => 'required|date|after:now',
            'end_time' => 'required|date|after:start_time',
            'estimated_duration' => 'nullable|numeric|min:0',
            'allowed_downtime' => 'boolean',
            'estimated_downtime' => 'nullable|string|max:100',
            'rollout_method' => 'required|in:staged,full',
            'batch_size' => 'nullable|integer|min:1',
            'auto_retry' => 'boolean',
            'pre_patch_checklist' => 'nullable|string',
            'post_patch_checklist' => 'nullable|string',
            'rollback_plan' => 'nullable|string',
            'additional_notes' => 'nullable|string',
            'target_ci_ids' => 'required|array|min:1',
            'target_ci_ids.*' => 'exists:configuration_items,id',
        ]);

        DB::transaction(function () use ($validated) {
            // Create patch job
            $patchJob = PatchJob::create($validated);

            // Create patch job targets
            foreach ($validated['target_ci_ids'] as $ciId) {
                PatchJobTarget::create([
                    'patch_job_id' => $patchJob->id,
                    'ci_id' => $ciId,
                    'status' => 'staged',
                ]);
            }
        });

        return redirect()->route('patch-jobs.index')
            ->with('success', 'Patch job berhasil dibuat.');
    }

    /**
     * Display the specified patch job.
     */
    public function show(PatchJob $patchJob)
    {
        $patchJob->load([
            'targets.ci',
            'prerequisitePatch',
            'dependentPatches'
        ]);

        // Get target statistics
        $targetStats = [
            'total' => $patchJob->targets->count(),
            'staged' => $patchJob->targets->where('status', 'staged')->count(),
            'deploying' => $patchJob->targets->where('status', 'deploying')->count(),
            'awaiting_reboot' => $patchJob->targets->where('status', 'awaiting_reboot')->count(),
            'succeeded' => $patchJob->targets->where('status', 'succeeded')->count(),
            'failed' => $patchJob->targets->where('status', 'failed')->count(),
        ];

        // Get recent activity logs
        $recentActivity = $patchJob->targets()
            ->with('ci')
            ->whereNotNull('start_time')
            ->whereNotNull('ci_id')
            ->orderBy('start_time', 'desc')
            ->limit(10)
            ->get();

        return view('patch-management.show', compact('patchJob', 'targetStats', 'recentActivity'));
    }

    /**
     * Show the form for editing the specified patch job.
     */
    public function edit(PatchJob $patchJob)
    {
        // Only allow editing if patch hasn't started
        if ($patchJob->start_time <= now()) {
            return redirect()->route('patch-jobs.show', $patchJob)
                ->with('warning', 'Patch job yang sudah dimulai tidak dapat diedit. Start time: ' . $patchJob->start_time->format('d/m/Y H:i'));
        }

        $prerequisitePatches = PatchJob::where('id', '!=', $patchJob->id)
            ->where('end_time', '<', $patchJob->start_time)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'patch_name']);

        // Get asset IDs with kategori 'ti' from arise database
        $tiAssetIds = DB::connection('arise')
            ->table('assets')
            ->where('kategori', 'ti')
            ->pluck('id')
            ->toArray();

        // Get configuration items that have asset_id in the TI assets
        $configurationItems = ConfigurationItem::active()
            ->whereIn('asset_id', $tiAssetIds)
            ->get(['id', 'name', 'hostname', 'ip_address', 'os_version']);

        $selectedCiIds = $patchJob->targets->pluck('ci_id')->toArray();

        return view('patch-management.edit', compact('patchJob', 'prerequisitePatches', 'configurationItems', 'selectedCiIds'));
    }

    /**
     * Update the specified patch job.
     */
    public function update(Request $request, PatchJob $patchJob)
    {
        // Only allow editing if patch hasn't started
        if ($patchJob->start_time <= now()) {
            return redirect()->route('patch-jobs.show', $patchJob)
                ->with('error', 'Patch job yang sudah dimulai tidak dapat diedit.');
        }

        $validated = $request->validate([
            'patch_name' => 'required|string|max:255',
            'patch_category' => 'required|in:security,critical,feature',
            'vendor' => 'required|in:windows,linux,third_party',
            'patch_version' => 'nullable|string|max:100',
            'release_note' => 'nullable|string',
            'target_device_group' => 'nullable|array',
            'environment' => 'required|in:production,testing,staging',
            'prerequisite_patch_id' => 'nullable|exists:patch_jobs,id',
            'start_time' => 'required|date|after:now',
            'end_time' => 'required|date|after:start_time',
            'estimated_duration' => 'nullable|numeric|min:0',
            'allowed_downtime' => 'boolean',
            'estimated_downtime' => 'nullable|string|max:100',
            'rollout_method' => 'required|in:staged,full',
            'batch_size' => 'nullable|integer|min:1',
            'auto_retry' => 'boolean',
            'pre_patch_checklist' => 'nullable|string',
            'post_patch_checklist' => 'nullable|string',
            'rollback_plan' => 'nullable|string',
            'additional_notes' => 'nullable|string',
            'target_ci_ids' => 'required|array|min:1',
            'target_ci_ids.*' => 'exists:configuration_items,id',
        ]);

        DB::transaction(function () use ($patchJob, $validated) {
            // Update patch job
            $patchJob->update($validated);

            // Update targets
            $patchJob->targets()->delete();
            foreach ($validated['target_ci_ids'] as $ciId) {
                PatchJobTarget::create([
                    'patch_job_id' => $patchJob->id,
                    'ci_id' => $ciId,
                    'status' => 'staged',
                ]);
            }
        });

        return redirect()->route('patch-jobs.show', $patchJob)
            ->with('success', 'Patch job berhasil diperbarui.');
    }

    /**
     * Remove the specified patch job.
     */
    public function destroy(PatchJob $patchJob)
    {
        // Only allow deletion if patch hasn't started
        if ($patchJob->start_time <= now()) {
            return redirect()->route('patch-jobs.index')
                ->with('error', 'Patch job yang sudah dimulai tidak dapat dihapus.');
        }

        $patchJob->delete();

        return redirect()->route('patch-jobs.index')
            ->with('success', 'Patch job berhasil dihapus.');
    }

    /**
     * Start patch deployment
     */
    public function start(PatchJob $patchJob)
    {
        if (!$patchJob->canStart()) {
            return redirect()->route('patch-jobs.show', $patchJob)
                ->with('error', 'Patch job belum dapat dimulai. Periksa prerequisite dan jadwal.');
        }

        // Start deployment based on rollout method
        if ($patchJob->rollout_method === 'full') {
            // Start all targets
            $patchJob->targets()->update([
                'status' => 'deploying',
                'start_time' => now(),
            ]);
        } else {
            // Start first batch
            $batchSize = $patchJob->batch_size ?? 1;
            $patchJob->targets()
                ->where('status', 'staged')
                ->limit($batchSize)
                ->update([
                    'status' => 'deploying',
                    'start_time' => now(),
                ]);
        }

        return redirect()->route('patch-jobs.show', $patchJob)
            ->with('success', 'Patch deployment telah dimulai.');
    }

    /**
     * Pause patch deployment
     */
    public function pause(PatchJob $patchJob)
    {
        // This would typically integrate with your deployment system
        // For now, we'll just update status to staged for deploying targets
        $patchJob->targets()
            ->where('status', 'deploying')
            ->update(['status' => 'staged']);

        return redirect()->route('patch-jobs.show', $patchJob)
            ->with('success', 'Patch deployment telah dijeda.');
    }

    /**
     * Resume patch deployment
     */
    public function resume(PatchJob $patchJob)
    {
        $batchSize = $patchJob->batch_size ?? 10;

        $patchJob->targets()
            ->where('status', 'staged')
            ->limit($batchSize)
            ->update([
                'status' => 'deploying',
                'start_time' => now(),
            ]);

        return redirect()->route('patch-jobs.show', $patchJob)
            ->with('success', 'Patch deployment telah dilanjutkan.');
    }

    /**
     * Execute rollback
     */
    public function rollback(PatchJob $patchJob)
    {
        // This would typically integrate with your deployment system
        // For demonstration, we'll mark all targets as staged
        $patchJob->targets()->update([
            'status' => 'staged',
            'start_time' => null,
            'end_time' => null,
            'error_code' => null,
            'error_message' => null,
        ]);

        return redirect()->route('patch-jobs.show', $patchJob)
            ->with('success', 'Rollback berhasil dilakukan.');
    }

    /**
     * Get patch job dashboard data
     */
    public function dashboard(Request $request)
    {
        // Calculate basic stats
        $totalPatches = PatchJob::count();
        $activePatchesCount = PatchJob::active()->count();
        $totalTargets = PatchJobTarget::count();
        $successRate = $this->calculateSuccessRate();

        // Calculate previous period stats for comparison
        $previousPeriodStart = now()->subDays(30);
        $currentPeriodStart = now()->subDays(30);

        $previousPatches = PatchJob::whereBetween('created_at', [$previousPeriodStart, $currentPeriodStart])->count();
        $patchesChange = $previousPatches > 0 ? round((($totalPatches - $previousPatches) / $previousPatches) * 100, 1) : 0;

        $previousSuccessRate = $this->calculateSuccessRateForPeriod($previousPeriodStart, $currentPeriodStart);
        $successRateChange = round($successRate - $previousSuccessRate, 1);

        $stats = [
            'total_patches' => $totalPatches,
            'patches_change' => $patchesChange,
            'success_rate' => $successRate,
            'success_rate_change' => $successRateChange,
            'active_patches' => $activePatchesCount,
            'total_targets' => $totalTargets,
        ];

        // System Health Overview
        $systemHealth = [
            'healthy_systems' => ConfigurationItem::where('status', 'active')->count(),
            'pending_patches' => PatchJob::upcoming()->count(),
            'critical_systems' => PatchJob::byCategory('security')->active()->count(),
            'compliance_rate' => $successRate,
        ];

        // Trend data for charts
        $trendData = $this->getTrendData($request->get('period', 'monthly'));

        // Status distribution
        $statusDistribution = [
            'completed' => PatchJob::completed()->count(),
            'in_progress' => PatchJob::active()->count(),
            'failed' => PatchJobTarget::where('status', 'failed')->count(),
            'pending' => PatchJob::upcoming()->count(),
        ];

        // Environment distribution
        $environmentDistribution = PatchJob::selectRaw('environment, count(*) as count')
            ->groupBy('environment')
            ->pluck('count', 'environment')
            ->toArray();

        // Ensure all environments are represented
        $allEnvironments = ['production', 'staging', 'development', 'test'];
        foreach ($allEnvironments as $env) {
            if (!isset($environmentDistribution[$env])) {
                $environmentDistribution[$env] = 0;
            }
        }

        // Category distribution
        $categoryDistribution = PatchJob::selectRaw('patch_category, count(*) as count')
            ->groupBy('patch_category')
            ->pluck('count', 'patch_category')
            ->toArray();

        // Ensure all categories are represented
        $allCategories = ['security', 'critical', 'regular'];
        foreach ($allCategories as $cat) {
            if (!isset($categoryDistribution[$cat])) {
                $categoryDistribution[$cat] = 0;
            }
        }

        // Recent activities
        $recentActivities = PatchJob::with('targets')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Upcoming patches
        $upcomingPatches = PatchJob::upcoming()
            ->withCount('targets')
            ->orderBy('start_time', 'asc')
            ->limit(10)
            ->get();

        // Remediation statistics
        $remediationStats = [
            'open_remediations' => PatchRemediation::where('status', 'open')->count(),
            'in_progress_remediations' => PatchRemediation::where('status', 'in_progress')->count(),
            'resolved_remediations' => PatchRemediation::where('status', 'resolved')->count(),
            'failed_targets' => PatchJobTarget::where('status', 'failed')->count(),
        ];

        return view('patch-management.dashboard', compact(
            'stats',
            'systemHealth',
            'trendData',
            'statusDistribution',
            'environmentDistribution',
            'categoryDistribution',
            'recentActivities',
            'upcomingPatches',
            'remediationStats'
        ));
    }

    /**
     * Get trend data for charts
     */
    private function getTrendData($period = 'monthly')
    {
        $labels = [];
        $deployed = [];
        $failed = [];

        switch ($period) {
            case 'daily':
                for ($i = 6; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $labels[] = $date->format('M j');
                    $deployed[] = PatchJobTarget::whereDate('end_time', $date)
                        ->where('status', 'succeeded')->count();
                    $failed[] = PatchJobTarget::whereDate('end_time', $date)
                        ->where('status', 'failed')->count();
                }
                break;
            case 'weekly':
                for ($i = 11; $i >= 0; $i--) {
                    $startOfWeek = now()->subWeeks($i)->startOfWeek();
                    $endOfWeek = now()->subWeeks($i)->endOfWeek();
                    $labels[] = $startOfWeek->format('M j');
                    $deployed[] = PatchJobTarget::whereBetween('end_time', [$startOfWeek, $endOfWeek])
                        ->where('status', 'succeeded')->count();
                    $failed[] = PatchJobTarget::whereBetween('end_time', [$startOfWeek, $endOfWeek])
                        ->where('status', 'failed')->count();
                }
                break;
            default: // monthly
                for ($i = 11; $i >= 0; $i--) {
                    $date = now()->subMonths($i);
                    $labels[] = $date->format('M Y');
                    $deployed[] = PatchJobTarget::whereYear('end_time', $date->year)
                        ->whereMonth('end_time', $date->month)
                        ->where('status', 'succeeded')->count();
                    $failed[] = PatchJobTarget::whereYear('end_time', $date->year)
                        ->whereMonth('end_time', $date->month)
                        ->where('status', 'failed')->count();
                }
        }

        return [
            'labels' => $labels,
            'deployed' => $deployed,
            'failed' => $failed,
        ];
    }

    /**
     * Calculate success rate for a specific period
     */
    private function calculateSuccessRateForPeriod($startDate, $endDate)
    {
        $totalTargets = PatchJobTarget::whereBetween('created_at', [$startDate, $endDate])->count();

        if ($totalTargets === 0) {
            return 100;
        }

        $successfulTargets = PatchJobTarget::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'succeeded')->count();

        return round(($successfulTargets / $totalTargets) * 100, 2);
    }

    /**
     * Get trend data via AJAX
     */
    public function getTrendDataAjax(Request $request)
    {
        $period = $request->get('period', 'monthly');
        $data = $this->getTrendData($period);

        return response()->json($data);
    }

    /**
     * Get active stats via AJAX
     */
    public function getActiveStats()
    {
        return response()->json([
            'active_patches' => PatchJob::active()->count(),
            'total_targets' => PatchJobTarget::count(),
        ]);
    }

    /**
     * Calculate overall success rate
     */
    private function calculateSuccessRate()
    {
        $totalTargets = PatchJobTarget::count();

        if ($totalTargets === 0) {
            return 100;
        }

        $successfulTargets = PatchJobTarget::where('status', 'succeeded')->count();

        return round(($successfulTargets / $totalTargets) * 100, 2);
    }

    /**
     * Create remediation for failed patch target
     */
    public function createRemediation(Request $request, $patchJobId, $targetId)
    {
        $request->validate([
            'error_code' => 'nullable|string|max:255',
            'error_message' => 'required|string',
            'auto_suggestion' => 'nullable|string',
        ]);

        $target = PatchJobTarget::where('patch_job_id', $patchJobId)
            ->where('id', $targetId)
            ->where('status', 'failed')
            ->firstOrFail();

        $remediation = PatchRemediation::updateOrCreate(
            [
                'patch_job_id' => $patchJobId,
                'ci_id' => $target->ci_id,
            ],
            [
                'error_code' => $request->error_code,
                'error_message' => $request->error_message,
                'failed_at' => $target->end_time ?: now(),
                'auto_suggestion' => $request->auto_suggestion,
                'status' => 'open',
                'retry_status' => 'pending',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Remediasi berhasil dibuat',
            'remediation' => $remediation->load(['configurationItem', 'handler']),
        ]);
    }

    /**
     * Update remediation status
     */
    public function updateRemediation(Request $request, $patchJobId, $remediationId)
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'notes' => 'nullable|string',
            'handled_by' => 'nullable|exists:users,id',
        ]);

        $remediation = PatchRemediation::where('patch_job_id', $patchJobId)
            ->where('id', $remediationId)
            ->firstOrFail();

        $updateData = [
            'status' => $request->status,
        ];

        if ($request->filled('notes')) {
            $updateData['notes'] = $request->notes;
        }

        if ($request->filled('handled_by')) {
            $updateData['handled_by'] = $request->handled_by;
        }

        $remediation->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Status remediasi berhasil diupdate',
            'remediation' => $remediation->load(['configurationItem', 'handler']),
        ]);
    }

    /**
     * Retry failed patch for remediation
     */
    public function retryPatch(Request $request, $patchJobId, $remediationId)
    {
        $remediation = PatchRemediation::where('patch_job_id', $patchJobId)
            ->where('id', $remediationId)
            ->firstOrFail();

        // Get patch job and configuration item
        $patchJob = PatchJob::findOrFail($patchJobId);
        $ci = ConfigurationItem::findOrFail($remediation->ci_id);

        // Increment retry count
        $remediation->incrementRetryCount();

        // Mapping vendor from patch job to os_type in CI
        // PatchJob vendor: windows, linux, third_party
        // ConfigurationItem os_type: windows, linux, other
        $vendorToOsTypeMapping = [
            'windows' => ['windows'],
            'linux' => ['linux'],
            'third_party' => ['windows', 'linux', 'other'], // third_party kompatibel dengan semua OS
        ];

        // Determine if os_type matches vendor
        $vendorFromPatch = strtolower($patchJob->vendor ?? '');
        $osTypeFromCI = strtolower($ci->os_type ?? '');

        $allowedOsTypes = $vendorToOsTypeMapping[$vendorFromPatch] ?? [];
        $osTypeMatches = in_array($osTypeFromCI, $allowedOsTypes);        // If OS type matches, mark as successful; otherwise mark as failed
        if ($osTypeMatches) {
            $remediation->markRetrySuccessful();

            // Update original patch target status
            PatchJobTarget::where('patch_job_id', $patchJobId)
                ->where('ci_id', $remediation->ci_id)
                ->update([
                    'status' => 'succeeded',
                    'end_time' => now(),
                    'error_code' => null,
                    'error_message' => null,
                ]);

            $message = 'Retry patch berhasil! OS type sesuai dengan vendor patch job. Target sekarang dalam status succeeded.';
            $retrySuccess = true;
        } else {
            $expectedOsTypesStr = implode(', ', $allowedOsTypes);
            $errorMessage = "OS type '{$osTypeFromCI}' tidak sesuai dengan vendor '{$vendorFromPatch}' dari patch job (expected: {$expectedOsTypesStr}).";
            $remediation->markRetryFailed($errorMessage);

            // Ensure patch target remains in failed status
            PatchJobTarget::where('patch_job_id', $patchJobId)
                ->where('ci_id', $remediation->ci_id)
                ->update([
                    'status' => 'failed',
                    'error_message' => $errorMessage,
                ]);

            $message = 'Retry patch gagal: OS type tidak sesuai dengan vendor patch job.';
            $retrySuccess = false;
        }

        return response()->json([
            'success' => $retrySuccess,
            'message' => $message,
            'remediation' => $remediation->load(['configurationItem', 'handler']),
        ]);
    }
    /**
     * Get remediations for a patch job
     */
    public function getRemediations($patchJobId)
    {
        $patchJob = PatchJob::findOrFail($patchJobId);

        $remediations = PatchRemediation::where('patch_job_id', $patchJobId)
            ->with(['configurationItem', 'handler'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'remediations' => $remediations,
            'statistics' => [
                'total' => $remediations->count(),
                'open' => $remediations->where('status', 'open')->count(),
                'in_progress' => $remediations->where('status', 'in_progress')->count(),
                'resolved' => $remediations->where('status', 'resolved')->count(),
                'closed' => $remediations->where('status', 'closed')->count(),
            ],
        ]);
    }

    /**
     * Auto-create remediations for all failed targets
     */
    public function autoCreateRemediations($patchJobId)
    {
        $patchJob = PatchJob::findOrFail($patchJobId);

        $failedTargets = PatchJobTarget::where('patch_job_id', $patchJobId)
            ->where('status', 'failed')
            ->whereDoesntHave('remediation')
            ->with('configurationItem')
            ->get();

        $created = 0;
        foreach ($failedTargets as $target) {
            // Generate auto suggestion based on error patterns
            $autoSuggestion = $this->generateAutoSuggestion($target->error_code, $target->error_message);

            PatchRemediation::create([
                'patch_job_id' => $patchJobId,
                'ci_id' => $target->ci_id,
                'error_code' => $target->error_code,
                'error_message' => $target->error_message,
                'failed_at' => $target->end_time ?: now(),
                'auto_suggestion' => $autoSuggestion,
                'status' => 'open',
                'retry_status' => 'pending',
            ]);

            $created++;
        }

        return response()->json([
            'success' => true,
            'message' => "Berhasil membuat {$created} remediasi otomatis",
            'created_count' => $created,
        ]);
    }

    /**
     * Generate auto suggestion based on error patterns
     */
    private function generateAutoSuggestion($errorCode, $errorMessage)
    {
        $suggestions = [
            // Windows Update errors
            '0x80070005' => 'Periksa permission administrator dan jalankan Windows Update sebagai administrator.',
            '0x8024402C' => 'Periksa koneksi internet dan restart Windows Update service.',
            '0x80240017' => 'Restart komputer dan coba jalankan update lagi.',

            // Linux package manager errors
            'E: Package' => 'Jalankan apt update untuk refresh repository, kemudian coba install ulang.',
            'dpkg: error' => 'Jalankan dpkg --configure -a untuk memperbaiki package yang rusak.',
            'Connection refused' => 'Periksa koneksi jaringan dan status repository server.',

            // Generic network errors
            'timeout' => 'Periksa koneksi jaringan dan firewall settings.',
            'connection' => 'Pastikan target sistem dapat diakses melalui jaringan.',
            'permission' => 'Periksa credential dan permission untuk mengakses sistem target.',
        ];

        foreach ($suggestions as $pattern => $suggestion) {
            if (stripos($errorCode . ' ' . $errorMessage, $pattern) !== false) {
                return $suggestion;
            }
        }

        return 'Periksa log sistem untuk detail error dan lakukan troubleshooting sesuai dokumentasi vendor.';
    }

    /**
     * @OA\Post(
     *     path="/api/patch-jobs/auto-complete-expired",
     *     tags={"Patch Jobs"},
     *     summary="Auto-complete patch jobs yang telah melewati end_time",
     *     description="Menentukan patch jobs yang end_time-nya telah berlalu dan menyelesaikan target-target yang belum final. Berguna untuk scheduler atau pemicu manual dari UI.",
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="dry_run", type="boolean", example=false, description="Jika true, tidak melakukan perubahan DB dan hanya menampilkan preview."),
     *             @OA\Property(property="limit", type="integer", example=50, description="Maks jumlah patch jobs yang diproses per run."),
     *             @OA\Property(property="patch_job_id", type="integer", example=123, description="Jika disediakan, proses hanya patch job ini."),
     *             @OA\Property(property="create_remediation", type="boolean", example=true, description="Jika false, tidak membuat PatchRemediation otomatis saat gagal.")
     *         )
     *     ),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Ringkasan hasil auto-complete",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Auto completion processed"),
     *             @OA\Property(property="processed_jobs_count", type="integer", example=2),
     *             @OA\Property(property="completed_count", type="integer", example=3),
     *             @OA\Property(property="completed_targets", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */
    public function autoCompleteExpiredJobs(Request $request)
    {
        $validated = $request->validate([
            'dry_run' => 'boolean',
            'limit' => 'nullable|integer|min:1|max:1000',
            'patch_job_id' => 'nullable|exists:patch_jobs,id',
            'create_remediation' => 'boolean'
        ]);

        $dryRun = $request->get('dry_run', false);
        $limit = $request->get('limit', 50);
        $patchJobId = $request->get('patch_job_id');
        $createRemediation = $request->get('create_remediation', true);

        $currentTime = now();
        $completedTargets = [];
        $errors = [];

        // Acquire lock to prevent overlapping runs
        $lock = Cache::lock('patch:auto_complete', 300);
        if (! $lock->get()) {
            return response()->json([
                'success' => false,
                'message' => 'Auto-complete already running. Try again later.'
            ], 423);
        }

        try {
            if ($patchJobId) {
                $expiredPatchJobs = PatchJob::where('id', $patchJobId)
                    ->where('end_time', '<=', $currentTime)
                    ->whereHas('targets', function ($q) {
                        $q->whereIn('status', ['staged', 'deploying', 'awaiting_reboot']);
                    })
                    ->with(['targets' => function ($q) {
                        $q->whereIn('status', ['staged', 'deploying', 'awaiting_reboot']);
                    }])->get();
            } else {
                $expiredPatchJobs = PatchJob::where('end_time', '<=', $currentTime)
                    ->whereHas('targets', function ($q) {
                        $q->whereIn('status', ['staged', 'deploying', 'awaiting_reboot']);
                    })
                    ->with(['targets' => function ($q) {
                        $q->whereIn('status', ['staged', 'deploying', 'awaiting_reboot']);
                    }])
                    ->limit($limit)
                    ->get();
            }

            foreach ($expiredPatchJobs as $patchJob) {
                foreach ($patchJob->targets as $target) {
                    $ci = $target->ci;
                    $previousStatus = $target->status;

                    try {
                        if ($dryRun) {
                            // Simulate outcome
                            if ($target->status === 'staged') {
                                $finalStatus = 'failed';
                                $reason = 'Deployment tidak dimulai sebelum batas waktu berakhir';
                                $remCreated = false;
                                $remId = null;
                            } else {
                                $isCompatible = $ci ? $this->checkVendorOsCompatibility($patchJob->vendor, $ci->os_type) : false;
                                if ($isCompatible) {
                                    $finalStatus = 'succeeded';
                                    $reason = 'Selesai otomatis';
                                } else {
                                    $finalStatus = 'failed';
                                    $reason = 'Patch tidak kompatibel dengan OS target atau CI tidak ditemukan';
                                }
                                $remCreated = false;
                                $remId = null;
                            }

                            $completedTargets[] = [
                                'target_id' => $target->id,
                                'patch_job_id' => $patchJob->id,
                                'ci_id' => $target->ci_id,
                                'ci_name' => $ci ? $ci->name : null,
                                'previous_status' => $previousStatus,
                                'final_status' => $finalStatus,
                                'reason' => $reason,
                                'remediation_created' => $remCreated,
                                'remediation_id' => $remId
                            ];

                            continue; // next target
                        }

                        // Real run: update each target inside a transaction to keep atomicity
                        DB::transaction(function () use ($patchJob, $target, $ci, $currentTime, $createRemediation, &$completedTargets, &$errors, $previousStatus) {
                            if ($target->status === 'staged') {
                                $target->update([
                                    'status' => 'failed',
                                    'end_time' => $currentTime,
                                    'error_code' => 'TIMEOUT',
                                    'error_message' => 'Deployment tidak dimulai sebelum batas waktu berakhir'
                                ]);

                                $remCreated = false;
                                $remId = null;
                                if ($createRemediation) {
                                    $existing = PatchRemediation::where('patch_job_id', $patchJob->id)
                                        ->where('ci_id', $target->ci_id)
                                        ->first();
                                    if (! $existing) {
                                        $autoSuggestion = $this->generateAutoSuggestion('TIMEOUT', 'Deployment tidak dimulai sebelum batas waktu berakhir');
                                        $rem = PatchRemediation::create([
                                            'patch_job_id' => $patchJob->id,
                                            'ci_id' => $target->ci_id,
                                            'error_code' => 'TIMEOUT',
                                            'error_message' => 'Deployment tidak dimulai sebelum batas waktu berakhir',
                                            'failed_at' => $currentTime,
                                            'auto_suggestion' => $autoSuggestion,
                                            'status' => 'open',
                                            'retry_count' => 0,
                                        ]);
                                        $remCreated = true;
                                        $remId = $rem->id;
                                    }
                                }

                                $completedTargets[] = [
                                    'target_id' => $target->id,
                                    'patch_job_id' => $patchJob->id,
                                    'ci_id' => $target->ci_id,
                                    'ci_name' => $ci ? $ci->name : null,
                                    'previous_status' => $previousStatus,
                                    'final_status' => 'failed',
                                    'reason' => 'Deployment tidak dimulai sebelum batas waktu berakhir',
                                    'remediation_created' => $remCreated,
                                    'remediation_id' => $remId
                                ];
                            } else {
                                $isCompatible = $ci ? $this->checkVendorOsCompatibility($patchJob->vendor, $ci->os_type) : false;

                                if ($isCompatible) {
                                    $target->update([
                                        'status' => 'succeeded',
                                        'end_time' => $currentTime,
                                        'error_code' => null,
                                        'error_message' => null
                                    ]);

                                    $completedTargets[] = [
                                        'target_id' => $target->id,
                                        'patch_job_id' => $patchJob->id,
                                        'ci_id' => $target->ci_id,
                                        'ci_name' => $ci ? $ci->name : null,
                                        'previous_status' => $previousStatus,
                                        'final_status' => 'succeeded',
                                        'reason' => 'Selesai otomatis',
                                        'remediation_created' => false,
                                        'remediation_id' => null
                                    ];
                                } else {
                                    $target->update([
                                        'status' => 'failed',
                                        'end_time' => $currentTime,
                                        'error_code' => 'INCOMPATIBLE',
                                        'error_message' => 'Patch tidak kompatibel dengan OS target atau CI tidak ditemukan'
                                    ]);

                                    $remCreated = false;
                                    $remId = null;
                                    if ($createRemediation) {
                                        $existing = PatchRemediation::where('patch_job_id', $patchJob->id)
                                            ->where('ci_id', $target->ci_id)
                                            ->first();
                                        if (! $existing) {
                                            $autoSuggestion = $this->generateAutoSuggestion('INCOMPATIBLE', 'Patch tidak kompatibel dengan OS target atau CI tidak ditemukan');
                                            $rem = PatchRemediation::create([
                                                'patch_job_id' => $patchJob->id,
                                                'ci_id' => $target->ci_id,
                                                'error_code' => 'INCOMPATIBLE',
                                                'error_message' => 'Patch tidak kompatibel dengan OS target atau CI tidak ditemukan',
                                                'failed_at' => $currentTime,
                                                'auto_suggestion' => $autoSuggestion,
                                                'status' => 'open',
                                                'retry_count' => 0,
                                            ]);
                                            $remCreated = true;
                                            $remId = $rem->id;
                                        }
                                    }

                                    $completedTargets[] = [
                                        'target_id' => $target->id,
                                        'patch_job_id' => $patchJob->id,
                                        'ci_id' => $target->ci_id,
                                        'ci_name' => $ci ? $ci->name : null,
                                        'previous_status' => $previousStatus,
                                        'final_status' => 'failed',
                                        'reason' => 'Patch tidak kompatibel dengan OS target atau CI tidak ditemukan',
                                        'remediation_created' => $remCreated,
                                        'remediation_id' => $remId
                                    ];
                                }
                            }
                        });
                    } catch (\Exception $e) {
                        $errors[] = ['target_id' => $target->id, 'message' => $e->getMessage()];
                    }
                }
            }
        } finally {
            // Release lock
            try {
                $lock->release();
            } catch (\Throwable $e) { /* ignore */
            }
        }

        $message = $dryRun ? "Dry run: " . count($completedTargets) . " targets would be completed (no DB changes)." : 'Auto completion processed';

        return response()->json([
            'success' => true,
            'message' => $message,
            'processed_jobs_count' => $expiredPatchJobs->count() ?? 0,
            'completed_count' => count($completedTargets),
            'completed_targets' => $completedTargets,
            'errors' => $errors,
            'current_time' => $currentTime->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Check if patch job has expired targets that need auto completion
     */
    public function checkExpiredTargets($patchJobId)
    {
        $patchJob = PatchJob::findOrFail($patchJobId);
        $currentTime = now();

        $hasExpired = $patchJob->end_time <= $currentTime;
        $incompleteTargets = $patchJob->targets()
            ->whereIn('status', ['staged', 'deploying', 'awaiting_reboot'])
            ->count();

        return response()->json([
            'has_expired' => $hasExpired,
            'incomplete_targets' => $incompleteTargets,
            'end_time' => $patchJob->end_time->format('Y-m-d H:i:s'),
            'current_time' => $currentTime->format('Y-m-d H:i:s'),
            'needs_auto_completion' => $hasExpired && $incompleteTargets > 0
        ]);
    }

    /**
     * Check vendor OS compatibility for auto-completion logic
     */
    private function checkVendorOsCompatibility($patchVendor, $osType)
    {
        $compatibilityMatrix = [
            'windows' => ['windows'],
            'linux' => ['linux'],
            'third_party' => ['windows', 'linux', 'other'], // third_party kompatibel dengan semua OS
        ];

        $compatibleOsTypes = $compatibilityMatrix[$patchVendor] ?? [];

        return in_array(strtolower($osType), array_map('strtolower', $compatibleOsTypes));
    }

    /**
     * Create remediation for auto-failed target
     */
    private function createRemediationForTarget($patchJob, $target, $errorCode, $errorMessage)
    {
        // Only create remediation if CI exists and doesn't already exist
        if ($target->ci_id && $target->ci) {
            $existing = PatchRemediation::where('patch_job_id', $patchJob->id)
                ->where('ci_id', $target->ci_id)
                ->first();

            if (!$existing) {
                PatchRemediation::create([
                    'patch_job_id' => $patchJob->id,
                    'ci_id' => $target->ci_id,
                    'error_code' => $errorCode,
                    'error_message' => $errorMessage,
                    'failed_at' => now(),
                    'auto_suggestion' => $this->generateAutoSuggestion($errorCode, $errorMessage),
                    'status' => 'open',
                    'retry_count' => 0,
                    'retry_status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
    }

    /**
     * Display patch compliance report
     */
    public function complianceReport(Request $request)
    {
        // Get date range from request or default to last 30 days
        $startDate = $request->get('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        // Convert to Carbon instances
        $startDate = Carbon::parse($startDate)->startOfDay();
        $endDate = Carbon::parse($endDate)->endOfDay();

        // Calculate overall compliance summary
        $overallSummary = $this->calculateOverallCompliance($startDate, $endDate);

        // Calculate compliance per OPD/Dinas
        $compliancePerDinas = $this->calculateCompliancePerDinas($startDate, $endDate);

        // Get out-of-date devices
        $outOfDateDevices = $this->getOutOfDateDevices($startDate, $endDate);

        // Get failed devices
        $failedDevices = $this->getFailedDevices($startDate, $endDate);

        // Get device details
        $deviceDetails = $this->getDeviceDetails($startDate, $endDate);

        // Calculate MTTP by severity
        $mttpBySeverity = $this->calculateMTTPBySeverity($startDate, $endDate);

        // Get error logs
        $errorLogs = $this->getErrorLogs($startDate, $endDate);

        // Get audit trail for recent patch jobs
        $auditTrail = $this->getAuditTrail($startDate, $endDate);

        return view('patch-management.compliance-report', compact(
            'overallSummary',
            'compliancePerDinas',
            'outOfDateDevices',
            'failedDevices',
            'deviceDetails',
            'mttpBySeverity',
            'errorLogs',
            'auditTrail',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Calculate overall compliance metrics
     */
    private function calculateOverallCompliance($startDate, $endDate)
    {
        $totalTargets = PatchJobTarget::whereHas('patchJob', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->count();

        $succeededTargets = PatchJobTarget::whereHas('patchJob', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->where('status', 'succeeded')->count();

        $failedTargets = PatchJobTarget::whereHas('patchJob', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->where('status', 'failed')->count();

        $partiallyFailedTargets = PatchJobTarget::whereHas('patchJob', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->whereIn('status', ['awaiting_reboot', 'deploying'])->count();

        $outOfDateTargets = PatchJobTarget::whereHas('patchJob', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })->where('status', 'staged')
            ->whereHas('patchJob', function ($query) {
                $query->where('end_time', '<', now());
            })->count();

        $complianceRate = $totalTargets > 0 ? round(($succeededTargets / $totalTargets) * 100, 1) : 0;

        return [
            'compliance_rate' => $complianceRate,
            'total_devices' => $totalTargets,
            'succeeded_devices' => $succeededTargets,
            'failed_devices' => $failedTargets,
            'partially_failed_devices' => $partiallyFailedTargets,
            'out_of_date_devices' => $outOfDateTargets,
        ];
    }

    /**
     * Calculate compliance per Dinas/OPD
     */
    private function calculateCompliancePerDinas($startDate, $endDate)
    {
        // Get all patch job targets with their CI data first
        $patchTargets = DB::table('patch_job_targets')
            ->join('patch_jobs', 'patch_job_targets.patch_job_id', '=', 'patch_jobs.id')
            ->join('configuration_items as ci', 'patch_job_targets.ci_id', '=', 'ci.id')
            ->whereBetween('patch_jobs.created_at', [$startDate, $endDate])
            ->select(
                'ci.dinas_id',
                'patch_job_targets.status'
            )
            ->get();

        // Get all dinas from the arise database
        $allDinas = DB::connection('arise')->table('dinas')->get(['id', 'nama']);
        $dinasMap = $allDinas->keyBy('id');

        // Group by dinas_id and calculate stats
        $groupedByDinas = $patchTargets->groupBy('dinas_id');

        $result = collect();

        foreach ($groupedByDinas as $dinasId => $targets) {
            $dinasName = $dinasMap->get($dinasId)->nama ?? 'Unknown Dinas';

            $totalDevices = $targets->count();
            $succeededDevices = $targets->where('status', 'succeeded')->count();
            $failedDevices = $targets->where('status', 'failed')->count();
            $partialDevices = $targets->whereIn('status', ['awaiting_reboot', 'deploying'])->count();
            $complianceRate = $totalDevices > 0 ? round(($succeededDevices / $totalDevices) * 100, 1) : 0;
            $problemDevices = $failedDevices + $partialDevices;

            $result->push([
                'dinas_name' => $dinasName,
                'total_devices' => $totalDevices,
                'compliance_rate' => $complianceRate,
                'problem_devices' => $problemDevices,
                'succeeded_devices' => $succeededDevices,
                'failed_devices' => $failedDevices,
                'partial_devices' => $partialDevices,
            ]);
        }

        return $result->sortByDesc('compliance_rate')->values();
    }

    /**
     * Get out-of-date devices
     */
    private function getOutOfDateDevices($startDate, $endDate)
    {
        return PatchJobTarget::with(['ci.dinas', 'patchJob'])
            ->whereHas('patchJob', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate])
                    ->where('end_time', '<', now());
            })
            ->where('status', 'staged')
            ->get()
            ->map(function ($target) {
                return [
                    'hostname' => $target->ci->hostname ?? $target->ci->name ?? 'N/A',
                    'dinas_name' => $target->ci->dinas->nama ?? 'N/A',
                    'patch_required' => $target->patchJob->patch_name,
                    'last_update' => $target->updated_at->format('Y-m-d'),
                    'status' => 'Out-of-date'
                ];
            });
    }

    /**
     * Get failed devices
     */
    private function getFailedDevices($startDate, $endDate)
    {
        return PatchJobTarget::with(['ci.dinas', 'patchJob'])
            ->whereHas('patchJob', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->where('status', 'failed')
            ->get()
            ->map(function ($target) {
                return [
                    'hostname' => $target->ci->hostname ?? $target->ci->name ?? 'N/A',
                    'dinas_name' => $target->ci->dinas->nama ?? 'N/A',
                    'patch_severity' => ucfirst($target->patchJob->patch_category),
                    'status' => 'Failed',
                    'error_code' => $target->error_code,
                    'error_message' => $target->error_message
                ];
            });
    }

    /**
     * Get device details
     */
    private function getDeviceDetails($startDate, $endDate)
    {
        return PatchJobTarget::with(['ci.dinas', 'patchJob'])
            ->whereHas('patchJob', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->get()
            ->map(function ($target) {
                $status = match ($target->status) {
                    'succeeded' => 'Up-to-date',
                    'failed' => 'Failed',
                    'awaiting_reboot', 'deploying' => 'Partially Failed',
                    'staged' => 'Outdated',
                    default => ucfirst($target->status)
                };

                return [
                    'hostname' => $target->ci->hostname ?? $target->ci->name ?? 'N/A',
                    'dinas_name' => $target->ci->dinas->nama ?? 'N/A',
                    'patch_installed' => $target->patchJob->patch_name,
                    'status' => $status
                ];
            });
    }

    /**
     * Calculate MTTP by severity
     */
    private function calculateMTTPBySeverity($startDate, $endDate)
    {
        $mttpData = DB::table('patch_job_targets')
            ->join('patch_jobs', 'patch_job_targets.patch_job_id', '=', 'patch_jobs.id')
            ->whereBetween('patch_jobs.created_at', [$startDate, $endDate])
            ->whereNotNull('patch_job_targets.start_time')
            ->whereNotNull('patch_job_targets.end_time')
            ->where('patch_job_targets.status', 'succeeded')
            ->select(
                'patch_jobs.patch_category',
                DB::raw('AVG(TIMESTAMPDIFF(HOUR, patch_job_targets.start_time, patch_job_targets.end_time)) as avg_hours')
            )
            ->groupBy('patch_jobs.patch_category')
            ->get();

        $result = [];
        foreach ($mttpData as $data) {
            $days = round($data->avg_hours / 24, 1);
            $result[$data->patch_category] = [
                'days' => $days,
                'description' => $this->getMTTPDescription($data->patch_category)
            ];
        }

        return $result;
    }

    /**
     * Get MTTP description by category
     */
    private function getMTTPDescription($category)
    {
        return match ($category) {
            'critical' => 'Rata-rata waktu install sejak patch dirilis',
            'security' => 'Butuh validasi manual',
            'feature' => 'Ukuran besar & perlu reboot',
            default => 'Waktu install standar'
        };
    }

    /**
     * Get error logs
     */
    private function getErrorLogs($startDate, $endDate)
    {
        return PatchJobTarget::whereHas('patchJob', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        })
            ->where('status', 'failed')
            ->whereNotNull('error_code')
            ->select('error_code', DB::raw('COUNT(*) as count'))
            ->groupBy('error_code')
            ->orderByDesc('count')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->error_code => $this->getErrorDescription($item->error_code)];
            });
    }

    /**
     * Get error description
     */
    private function getErrorDescription($errorCode)
    {
        $descriptions = [
            '0x80240023' => 'Corrupt package',
            '0x80072EE2' => 'Network Timeout',
            'ERR_ACCESS_DENIED' => 'Access Denied',
            'ERR_DISK_SPACE' => 'Insufficient Disk Space',
            'TIMEOUT' => 'Operation Timeout',
            'INCOMPATIBLE' => 'Incompatible System'
        ];

        return $descriptions[$errorCode] ?? 'Unknown Error';
    }

    /**
     * Get audit trail
     */
    private function getAuditTrail($startDate, $endDate)
    {
        return PatchJob::with('targets')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($patchJob) {
                return [
                    'patch_name' => $patchJob->patch_name,
                    'created_at' => $patchJob->created_at->format('d M Y - H:i'),
                    'start_time' => $patchJob->start_time->format('d M Y (H:i-') . $patchJob->end_time->format('H:i)'),
                    'rollout_method' => ucfirst($patchJob->rollout_method) . ' Rollout',
                    'target_count' => $patchJob->targets->count(),
                    'failed_count' => $patchJob->targets->where('status', 'failed')->count(),
                    'succeeded_count' => $patchJob->targets->where('status', 'succeeded')->count()
                ];
            });
    }

    /**
     * Export compliance report as PDF
     */
    public function exportCompliancePDF(Request $request)
    {
        $startDate = $request->get('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $startDate = Carbon::parse($startDate)->startOfDay();
        $endDate = Carbon::parse($endDate)->endOfDay();

        // Get all data for PDF
        $data = [
            'period' => $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y'),
            'generated_at' => now()->format('d M Y H:i'),
            'overallSummary' => $this->calculateOverallCompliance($startDate, $endDate),
            'compliancePerDinas' => $this->calculateCompliancePerDinas($startDate, $endDate),
            'outOfDateDevices' => $this->getOutOfDateDevices($startDate, $endDate),
            'failedDevices' => $this->getFailedDevices($startDate, $endDate),
            'deviceDetails' => $this->getDeviceDetails($startDate, $endDate),
            'mttpBySeverity' => $this->calculateMTTPBySeverity($startDate, $endDate),
            'errorLogs' => $this->getErrorLogs($startDate, $endDate),
            'auditTrail' => $this->getAuditTrail($startDate, $endDate)
        ];

        $pdf = \PDF::loadView('patch-management.compliance-report-pdf', $data);
        $pdf->setPaper('A4', 'portrait');

        $filename = 'patch_compliance_report_' . $startDate->format('Y_m_d') . '_to_' . $endDate->format('Y_m_d') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export compliance report as CSV
     */
    public function exportComplianceCSV(Request $request)
    {
        $startDate = $request->get('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $startDate = Carbon::parse($startDate)->startOfDay();
        $endDate = Carbon::parse($endDate)->endOfDay();

        $deviceDetails = $this->getDeviceDetails($startDate, $endDate);

        $filename = 'patch_compliance_report_' . $startDate->format('Y_m_d') . '_to_' . $endDate->format('Y_m_d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($deviceDetails) {
            $file = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($file, ['Hostname', 'OPD/Dinas', 'Patch Terpasang', 'Status']);

            // Add data rows
            foreach ($deviceDetails as $device) {
                fputcsv($file, [
                    $device['hostname'],
                    $device['dinas_name'],
                    $device['patch_installed'],
                    $device['status']
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
