<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PatchJob;
use App\Models\PatchJobTarget;
use App\Models\PatchRemediation;
use App\Models\ConfigurationItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Http\Resources\PatchJobResource;
use App\Http\Resources\PatchJobTargetResource;
use Illuminate\Support\Str;

class PatchJobController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
    }

    /**
     * GET /api/patch-jobs
     * Return paginated list of patch jobs for mobile display.
     *
     * Optional query params: page, per_page, category, environment, vendor, status, search
     *
     * @OA\Get(
     *     path="/api/patch-jobs",
     *     tags={"Patch Jobs"},
     *     summary="Get paginated patch jobs for mobile",
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object",
     *                 @OA\Property(property="id", type="integer", example=123),
     *                 @OA\Property(property="patch_name", type="string", example="Contoh Nama Patch"),
     *                 @OA\Property(property="patch_version", type="string", example="KB50005")
     *             )),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=10),
     *                 @OA\Property(property="total", type="integer", example=5),
     *                 @OA\Property(property="last_page", type="integer", example=1)
     *             ),
     *             @OA\Property(property="links", type="object",
     *                 @OA\Property(property="first", type="string", example="https://example.com/api/patch-jobs?page=1"),
     *                 @OA\Property(property="prev", type="string", example=null),
     *                 @OA\Property(property="next", type="string", example=null),
     *                 @OA\Property(property="last", type="string", example="https://example.com/api/patch-jobs?page=1")
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);

        $query = PatchJob::query();

        if ($request->filled('category')) {
            $query->where('patch_category', $request->get('category'));
        }

        if ($request->filled('environment')) {
            $query->where('environment', $request->get('environment'));
        }

        if ($request->filled('vendor')) {
            $query->where('vendor', $request->get('vendor'));
        }

        if ($request->filled('status')) {
            switch ($request->get('status')) {
                case 'active':
                    $query->where('start_time', '<=', now())->where('end_time', '>=', now());
                    break;
                case 'upcoming':
                    $query->where('start_time', '>', now());
                    break;
                case 'completed':
                    $query->where('end_time', '<', now());
                    break;
            }
        }

        if ($request->filled('search')) {
            $q = $request->get('search');
            $query->where('patch_name', 'LIKE', "%{$q}%");
        }

        $patchJobs = $query->withCount('targets')
            ->orderBy('start_time', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        $items = PatchJobResource::collection($patchJobs->items())->resolve();

        $meta = [
            'current_page' => $patchJobs->currentPage(),
            'per_page' => $patchJobs->perPage(),
            'total' => $patchJobs->total(),
            'last_page' => $patchJobs->lastPage(),
        ];

        $links = [
            'first' => $patchJobs->url(1),
            'prev' => $patchJobs->previousPageUrl(),
            'next' => $patchJobs->nextPageUrl(),
            'last' => $patchJobs->url($patchJobs->lastPage()),
        ];

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => $meta,
            'links' => $links,
        ], 200);
    }

    /**
     * POST /api/patch-jobs
     * Membuat patch job baru berdasarkan payload dari mobile app.
     * Validasi sesuai rules di controller web `store`.
     *
     * @OA\Post(
     *     path="/api/patch-jobs",
     *     tags={"Patch Jobs"},
     *     summary="Buat patch job baru",
     *     description="Membuat patch job baru dan menambahkan target configuration items.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Payload pembuatan patch job (format JSON)",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="patch_name", type="string", example="Contoh Nama Patch"),
     *             @OA\Property(property="patch_version", type="string", example="KB50005"),
     *             @OA\Property(property="patch_category", type="string", example="security"),
     *             @OA\Property(property="vendor", type="string", example="windows"),
     *             @OA\Property(property="environment", type="string", example="production"),
     *             @OA\Property(property="release_note", type="string", example="Perbaikan keamanan pada modul X"),
     *             @OA\Property(property="start_time", type="string", format="date-time", example="2025-11-23T10:00:00Z"),
     *             @OA\Property(property="end_time", type="string", format="date-time", example="2025-11-24T10:00:00Z"),
     *             @OA\Property(property="estimated_duration", type="number", example=24),
     *             @OA\Property(property="allowed_downtime", type="boolean", example=true),
     *             @OA\Property(property="estimated_downtime", type="string", example="15 menit"),
     *             @OA\Property(property="rollout_method", type="string", example="staged"),
     *             @OA\Property(property="batch_size", type="integer", example=10),
     *             @OA\Property(property="auto_retry", type="boolean", example=false),
     *             @OA\Property(property="pre_patch_checklist", type="string"),
     *             @OA\Property(property="post_patch_checklist", type="string"),
     *             @OA\Property(property="rollback_plan", type="string"),
     *             @OA\Property(property="additional_notes", type="string"),
     *             @OA\Property(
     *                 property="target_ci_ids",
     *                 type="array",
     *                 @OA\Items(type="integer"),
     *                 example={123,456}
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Patch job berhasil dibuat",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Patch job berhasil dibuat"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=123),
     *                 @OA\Property(property="patch_name", type="string", example="Contoh Nama Patch"),
     *                 @OA\Property(property="targets_count", type="integer", example=7)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validasi gagal",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="The selected target_ci_ids.0 is invalid. (and 1 more error)"),
     *             @OA\Property(property="errors", type="object", description="Object of validation errors per field")
     *         )
     *     )
     * )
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

        DB::transaction(function () use ($validated, $request, &$patchJob) {
            $patchJob = PatchJob::create($validated);

            foreach ($validated['target_ci_ids'] as $ciId) {
                PatchJobTarget::create([
                    'patch_job_id' => $patchJob->id,
                    'ci_id' => $ciId,
                    'status' => 'staged',
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Patch job berhasil dibuat',
            'data' => new PatchJobResource($patchJob->loadCount('targets'))
        ], 201);
    }

    /**
     * GET /api/patch-jobs/stats
     * Mengembalikan ringkasan statistik dashboard patch job (sama seperti tampilan web).
     *
     * Parameter query opsional:
     * - period: (string) rentang data untuk trend (daily, weekly, monthly). Default: monthly
     *
     * @OA\Get(
     *     path="/api/patch-jobs/stats",
     *     tags={"Patch Jobs"},
     *     summary="Ambil statistik dashboard patch job",
     *     description="Mengembalikan statistik ringkas yang digunakan pada dashboard (total patch, active, trend, remediation, dsb).",
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         description="Periode untuk data trend: daily, weekly, monthly",
     *         @OA\Schema(type="string")
     *     ),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil statistik",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="stats", type="object",
     *                     @OA\Property(property="total_patches", type="integer", example=12),
     *                     @OA\Property(property="patches_change", type="number", example=5.2),
     *                     @OA\Property(property="success_rate", type="number", example=92.5),
     *                     @OA\Property(property="active_patches", type="integer", example=3),
     *                     @OA\Property(property="total_targets", type="integer", example=120)
     *                 ),
     *                 @OA\Property(property="systemHealth", type="object",
     *                     @OA\Property(property="healthy_systems", type="integer", example=100),
     *                     @OA\Property(property="pending_patches", type="integer", example=5),
     *                     @OA\Property(property="critical_systems", type="integer", example=2),
     *                     @OA\Property(property="compliance_rate", type="number", example=92.5)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="Gagal mengambil statistik")
     * )
     */
    public function getStats(Request $request)
    {
        try {
            // Basic stats (mirrors web controller -> dashboard())
            $totalPatches = PatchJob::count();
            $activePatchesCount = PatchJob::active()->count();
            $totalTargets = PatchJobTarget::count();
            $successRate = $this->calculateSuccessRate();

            // Previous period (kept same as web controller logic for parity)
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

            // Trend data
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

            $allCategories = ['security', 'critical', 'regular'];
            foreach ($allCategories as $cat) {
                if (!isset($categoryDistribution[$cat])) {
                    $categoryDistribution[$cat] = 0;
                }
            }

            // Recent activities & upcoming patches
            $recentActivities = PatchJob::with('targets')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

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

            $response = compact(
                'stats',
                'systemHealth',
                'trendData',
                'statusDistribution',
                'environmentDistribution',
                'categoryDistribution',
                'recentActivities',
                'upcomingPatches',
                'remediationStats'
            );

            return response()->json([
                'success' => true,
                'data' => $response
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to collect statistics',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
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
     * GET /api/patch-jobs/{patch_job}
     * Detail Patch Job for mobile view
     */
    /**
     * @OA\Get(
     *     path="/api/patch-jobs/{patch_job}",
     *     tags={"Patch Jobs"},
     *     summary="Ambil detail patch job",
     *     description="Mengembalikan data detail sebuah patch job yang digunakan pada tampilan mobile (header, counts, progress, dsb).",
     *     @OA\Parameter(name="patch_job", in="path", required=true, description="ID patch job", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="include_targets_summary", in="query", required=false, description="Jika true akan menyertakan ringkasan targets (opsional)", @OA\Schema(type="boolean")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil detail patch job",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=123),
     *                 @OA\Property(property="patch_name", type="string", example="Contoh Nama Patch"),
     *                 @OA\Property(property="vendor", type="string", example="windows"),
     *                 @OA\Property(property="environment", type="string", example="production"),
     *                 @OA\Property(property="patch_category", type="string", example="security"),
     *                 @OA\Property(property="patch_category_label", type="string", example="Security"),
     *                 @OA\Property(property="patch_version", type="string", example="KB50005"),
     *                 @OA\Property(property="start_time", type="string", format="date-time", example="2025-11-23T10:00:00Z"),
     *                 @OA\Property(property="start_time_display", type="string", example="23 Nov 2025 10.00"),
     *                 @OA\Property(property="end_time", type="string", format="date-time", example="2025-11-24T10:00:00Z"),
     *                 @OA\Property(property="end_time_display", type="string", example="24 Nov 2025 10.00"),
     *                 @OA\Property(property="estimated_downtime", type="string", example="15 Menit"),
     *                 @OA\Property(property="allowed_downtime", type="boolean", example=true),
     *                 @OA\Property(property="rollout_method", type="string", example="staged"),
     *                 @OA\Property(property="batch_size", type="integer", example=10),
     *                 @OA\Property(property="counts", type="object",
     *                     @OA\Property(property="total", type="integer", example=7),
     *                     @OA\Property(property="staged", type="integer", example=2),
     *                     @OA\Property(property="deploying", type="integer", example=4),
     *                     @OA\Property(property="awaiting_reboot", type="integer", example=2),
     *                     @OA\Property(property="succeeded", type="integer", example=1),
     *                     @OA\Property(property="failed", type="integer", example=2)
     *                 ),
     *                 @OA\Property(property="progress_percentage", type="number", example=57.1),
     *                 @OA\Property(property="overall_status_label", type="string", example="Sedang Berjalan"),
     *                 @OA\Property(property="targets_count", type="integer", example=7)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Patch job tidak ditemukan")
     * )
     */
    public function show(PatchJob $patchJob)
    {
        $patchJob->loadCount('targets');

        $counts = [
            'total' => $patchJob->targets()->count(),
            'staged' => $patchJob->targets()->where('status', 'staged')->count(),
            'deploying' => $patchJob->targets()->where('status', 'deploying')->count(),
            'awaiting_reboot' => $patchJob->targets()->where('status', 'awaiting_reboot')->count(),
            'succeeded' => $patchJob->targets()->where('status', 'succeeded')->count(),
            'failed' => $patchJob->targets()->where('status', 'failed')->count(),
        ];

        $completed = $counts['succeeded'] + $counts['failed'];
        $progress = $counts['total'] ? round(($completed / $counts['total']) * 100, 1) : 0;

        $resource = (new PatchJobResource($patchJob))->resolve();
        if (!is_array($resource)) {
            $resource = (array) $resource;
        }

        $resource['counts'] = $counts;
        $resource['progress_percentage'] = $progress;
        $resource['overall_status_label'] = $this->mapOverallStatusLabel($patchJob->overall_status ?? null);

        return response()->json(['success' => true, 'data' => $resource], 200);
    }

    /**
     * GET /api/patch-jobs/{patch_job}/targets/stats
     * Aggregated target stats for a patch job
     */
    /**
     * @OA\Get(
     *     path="/api/patch-jobs/{patch_job}/targets/stats",
     *     tags={"Patch Jobs"},
     *     summary="Ambil statistik targets pada sebuah patch job",
     *     description="Mengembalikan jumlah targets per status, persentase progress, serta ringkasan error untuk patch job tertentu.",
     *     @OA\Parameter(name="patch_job", in="path", required=true, description="ID patch job", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="period", in="query", required=false, description="Periode ringkasan (daily, weekly, monthly) - opsional", @OA\Schema(type="string")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil statistik targets",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="patch_job_id", type="integer", example=123),
     *                 @OA\Property(property="total_targets", type="integer", example=7),
     *                 @OA\Property(property="counts", type="object",
     *                     @OA\Property(property="staged", type="integer", example=2),
     *                     @OA\Property(property="deploying", type="integer", example=4),
     *                     @OA\Property(property="awaiting_reboot", type="integer", example=2),
     *                     @OA\Property(property="succeeded", type="integer", example=1),
     *                     @OA\Property(property="failed", type="integer", example=2)
     *                 ),
     *                 @OA\Property(property="progress_percentage", type="number", example=57.1),
     *                 @OA\Property(property="top_errors", type="array", @OA\Items(type="object", @OA\Property(property="error_code", type="string", example="ERR_DISK_SPACE"), @OA\Property(property="count", type="integer", example=2))),
     *                 @OA\Property(property="last_update", type="string", format="date-time", example="2025-12-09T09:32:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Patch job tidak ditemukan")
     * )
     */
    public function targetStats(Request $request, PatchJob $patchJob)
    {
        $counts = $patchJob->targets()
            ->selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $allStatuses = ['staged', 'deploying', 'awaiting_reboot', 'succeeded', 'failed'];
        foreach ($allStatuses as $s) {
            if (!isset($counts[$s])) {
                $counts[$s] = 0;
            }
        }

        $total = array_sum($counts);
        $completed = ($counts['succeeded'] ?? 0) + ($counts['failed'] ?? 0);
        $progress = $total ? round(($completed / $total) * 100, 1) : 0;

        $topErrors = PatchJobTarget::where('patch_job_id', $patchJob->id)
            ->whereNotNull('error_code')
            ->select('error_code', DB::raw('count(*) as count'))
            ->groupBy('error_code')
            ->orderByDesc('count')
            ->limit(3)
            ->get()
            ->map(function ($r) {
                return ['error_code' => $r->error_code, 'count' => (int) $r->count];
            })
            ->values();

        $lastUpdate = PatchJobTarget::where('patch_job_id', $patchJob->id)->max('updated_at');

        return response()->json([
            'success' => true,
            'data' => [
                'patch_job_id' => $patchJob->id,
                'total_targets' => $total,
                'counts' => $counts,
                'progress_percentage' => $progress,
                'top_errors' => $topErrors,
                'last_update' => $lastUpdate ? Carbon::parse($lastUpdate)->toIso8601String() : null,
            ]
        ], 200);
    }

    /**
     * GET /api/patch-jobs/{patch_job}/targets
     * Paginated list of targets for a patch job (mobile)
     */
    /**
     * @OA\Get(
     *     path="/api/patch-jobs/{patch_job}/targets",
     *     tags={"Patch Jobs"},
     *     summary="Daftar targets patch job (dipaginate)",
     *     description="Mengembalikan daftar targets untuk patch job tertentu, mendukung filter status dan pencarian (nama/IP/hostname).",
     *     @OA\Parameter(name="patch_job", in="path", required=true, description="ID patch job", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", description="Filter status target: staged, deploying, awaiting_reboot, succeeded, failed", @OA\Schema(type="string")),
     *     @OA\Parameter(name="search", in="query", description="Pencarian CI name / hostname / IP", @OA\Schema(type="string")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil daftar targets",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object",
     *                 @OA\Property(property="id", type="integer", example=987),
     *                 @OA\Property(property="ci_id", type="integer", example=45),
     *                 @OA\Property(property="ci_name", type="string", example="CI Laptop 1"),
     *                 @OA\Property(property="hostname", type="string", example="ci-laptop-1"),
     *                 @OA\Property(property="ip_address", type="string", example="192.168.1.1"),
     *                 @OA\Property(property="status", type="string", example="staged"),
     *                 @OA\Property(property="status_label", type="string", example="Menunggu"),
     *                 @OA\Property(property="start_time", type="string", format="date-time", example="2025-11-23T10:00:00Z"),
     *                 @OA\Property(property="start_time_display", type="string", example="23/11/2025 10:00"),
     *                 @OA\Property(property="end_time", type="string", format="date-time", example="2025-11-24T10:00:00Z"),
     *                 @OA\Property(property="end_time_display", type="string", example="24/11/2025 10:00"),
     *                 @OA\Property(property="execution_duration_display", type="string", example="15m"),
     *                 @OA\Property(property="error_code", type="string", example="ERR_DISK_SPACE"),
     *                 @OA\Property(property="short_error", type="string", example="Disk penuh saat patching..."),
     *                 @OA\Property(property="has_remediation", type="boolean", example=true)
     *             )),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=20),
     *                 @OA\Property(property="total", type="integer", example=2),
     *                 @OA\Property(property="last_page", type="integer", example=1)
     *             ),
     *             @OA\Property(property="links", type="object",
     *                 @OA\Property(property="first", type="string", example="https://example.com/api/patch-jobs/123/targets?page=1"),
     *                 @OA\Property(property="prev", type="string", example=null),
     *                 @OA\Property(property="next", type="string", example=null),
     *                 @OA\Property(property="last", type="string", example="https://example.com/api/patch-jobs/123/targets?page=1")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Patch job tidak ditemukan")
     * )
     */
    public function targets(Request $request, PatchJob $patchJob)
    {
        $perPage = (int) $request->get('per_page', 20);

        $query = $patchJob->targets()->with('ci:id,name,hostname,ip_address,os_version');

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('search')) {
            $q = $request->get('search');
            $query->whereHas('ci', function ($qq) use ($q) {
                $qq->where('name', 'LIKE', "%{$q}%")
                    ->orWhere('hostname', 'LIKE', "%{$q}%")
                    ->orWhere('ip_address', 'LIKE', "%{$q}%");
            });
        }

        $targets = $query->orderBy('created_at', 'asc')
            ->paginate($perPage)
            ->appends($request->query());

        $items = PatchJobTargetResource::collection($targets->getCollection())->resolve();

        $meta = [
            'current_page' => $targets->currentPage(),
            'per_page' => $targets->perPage(),
            'total' => $targets->total(),
            'last_page' => $targets->lastPage(),
        ];

        $links = [
            'first' => $targets->url(1),
            'prev' => $targets->previousPageUrl(),
            'next' => $targets->nextPageUrl(),
            'last' => $targets->url($targets->lastPage()),
        ];

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => $meta,
            'links' => $links,
        ], 200);
    }

    private function mapOverallStatusLabel($status)
    {
        return match ($status) {
            'completed_success' => 'Selesai Sukses',
            'completed_with_failures' => 'Selesai (Gagal sebagian)',
            'in_progress' => 'Sedang Berjalan',
            'staged', 'no_targets' => 'Menunggu',
            default => ucfirst($status ?? ''),
        };
    }
}
