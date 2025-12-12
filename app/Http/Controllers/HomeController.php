<?php

namespace App\Http\Controllers;

use App\Models\ChangeManagement;
use App\Models\PatchJob;
use App\Models\PatchJobTarget;
use App\Models\ConfigurationItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        // Total RFC
        $totalRfc = ChangeManagement::count();

        // Pending Approval (status approved_internal)
        $pendingApproval = ChangeManagement::where('status', 'approved_internal')->count();

        // In Progress (status implemented)
        $inProgress = ChangeManagement::where('status', 'implemented')->count();

        // Completed / Failed (dari status_implementasi)
        $completed = ChangeManagement::where('status_implementasi', 'berhasil')->count();
        $failed = ChangeManagement::where('status_implementasi', 'gagal')->count();

        // Patch Pending (bulan sekarang)
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $patchPending = PatchJob::whereBetween('start_time', [$startOfMonth, $endOfMonth])
            ->count();

        // Top 10 newest RFC with status in_review
        $topInReviewRfc = $this->topInReviewRfc();

        // Patch Compliance Statistics
        $patchStats = $this->patchComplianceStats();

        // Asset Management Statistics
        $assetStats = $this->assetManagementStats();

        return view('home', [
            'totalRfc' => $totalRfc,
            'pendingApproval' => $pendingApproval,
            'inProgress' => $inProgress,
            'completed' => $completed,
            'failed' => $failed,
            'patchPending' => $patchPending,
            'topInReviewRfc' => $topInReviewRfc,
            'patchStats' => $patchStats,
            'assetStats' => $assetStats,
        ]);
    }

    public function blank()
    {
        return view('layouts.blank-page');
    }

    /**
     * Get top 10 newest RFC with status in_review.
     * Columns: RFC ID, Pemohon, Jenis Perubahan, Prioritas (from level_dampak)
     * Returns collection with eager loaded pembuat relationship.
     */
    private function topInReviewRfc()
    {
        return ChangeManagement::where('status', 'in_review')
            ->with(['pembuat'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
    }

    /**
     * Get Patch Compliance Statistics
     * Returns array with:
     * - compliance_rate: Percentage of successfully deployed patches
     * - active_jobs: Number of patch jobs currently running
     * - failed_patches: Total number of failed patch targets
     * - outdated_devices: Number of devices with overdue maintenance
     */
    private function patchComplianceStats()
    {
        // 1. Patch Compliance Rate = (succeeded targets / total targets) * 100
        $totalTargets = PatchJobTarget::count();
        $succeededTargets = PatchJobTarget::where('status', 'succeeded')->count();
        $complianceRate = $totalTargets > 0
            ? round(($succeededTargets / $totalTargets) * 100, 1)
            : 0;

        // 2. Patch Active Jobs = PatchJob where start_time <= now <= end_time
        $activeJobs = PatchJob::where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->count();

        // 3. Patch Failed = Count of failed PatchJobTarget
        $failedPatches = PatchJobTarget::where('status', 'failed')->count();

        // 4. Outdated Devices = ConfigurationItem with overdue maintenance
        // Logic: WHERE status = 'active' AND (
        //   (maintenance_period = 'monthly' AND DATE_ADD(maintenance_date, INTERVAL 1 MONTH) < NOW())
        //   OR (maintenance_period = 'weekly' AND DATE_ADD(maintenance_date, INTERVAL 1 WEEK) < NOW())
        // )
        $outdatedDevices = ConfigurationItem::where('status', 'active')
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->where('maintenance_period', 'monthly')
                        ->whereRaw('DATE_ADD(maintenance_date, INTERVAL 1 MONTH) < NOW()');
                })->orWhere(function ($q) {
                    $q->where('maintenance_period', 'weekly')
                        ->whereRaw('DATE_ADD(maintenance_date, INTERVAL 1 WEEK) < NOW()');
                });
            })
            ->count();

        return [
            'compliance_rate' => $complianceRate,
            'active_jobs' => $activeJobs,
            'failed_patches' => $failedPatches,
            'outdated_devices' => $outdatedDevices,
        ];
    }

    /**
     * Get Asset Management Statistics
     * Returns array with:
     * - total_assets: Total number of active configuration items
     * - high_risk_assets: Number of assets with high risk classification from Arise
     * - assets_under_change: Number of assets currently involved in active RFCs
     */
    private function assetManagementStats()
    {
        // 1. Total Active Assets = COUNT(ConfigurationItem WHERE status = 'active')
        $totalAssets = ConfigurationItem::where('status', 'active')->count();

        // 2. High Risk Assets = Assets with high risk from Arise risiko_penilaian table
        // Query: Join Arise risiko_penilaian, filter by label_klasifikasi = 'Tinggi'
        // Then count matching ConfigurationItems in Trace that are active
        $highRiskAssetIds = DB::connection('arise')
            ->table('risiko_penilaian')
            ->where('label_klasifikasi', 'Tinggi')
            ->distinct()
            ->pluck('asset_id')
            ->toArray();

        $highRiskAssets = !empty($highRiskAssetIds)
            ? ConfigurationItem::where('status', 'active')
            ->whereIn('asset_id', $highRiskAssetIds)
            ->count()
            : 0;

        // 3. Assets Under Change = Assets involved in active RFCs
        // Query: ChangeManagement WHERE status IN ('in_review', 'approved_internal', 'implemented')
        // Collect unique asset IDs from both id_aset (single) and aset_terdampak (json array)
        // Count: Total unique assets (even if in multiple RFCs, count as 1)
        $activeRfcs = ChangeManagement::whereNotIn('status', [
            'completed',
            'rejected',
        ])->get();

        $assetIds = collect();
        foreach ($activeRfcs as $rfc) {
            // Add single asset ID
            if ($rfc->id_aset) {
                $assetIds->push($rfc->id_aset);
            }

            // Add multiple assets from json field if exists
            if ($rfc->aset_terdampak && is_array($rfc->aset_terdampak)) {
                $assetIds = $assetIds->merge($rfc->aset_terdampak);
            }
        }

        // Count unique assets (same asset in multiple RFC = 1)
        $assetsUnderChange = $assetIds->unique()->filter()->count();

        return [
            'total_assets' => $totalAssets,
            'high_risk_assets' => $highRiskAssets,
            'assets_under_change' => $assetsUnderChange,
        ];
    }
}
