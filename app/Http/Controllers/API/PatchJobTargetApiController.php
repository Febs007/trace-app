<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PatchJob;
use App\Models\PatchJobTarget;
use App\Models\PatchRemediation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Http\Resources\PatchJobTargetResource;
use Illuminate\Support\Str;

class PatchJobTargetApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
    }

    /**
     * @OA\Get(
     *     path="/api/patch-jobs/{patch_job}/targets/{target}",
     *     tags={"Patch Jobs"},
     *     summary="Ambil detail target patch job",
     *     description="Mengembalikan detail sebuah target patch job yang digunakan pada tampilan mobile (info CI, status, waktu, error, dsb).",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="target", in="path", required=true, @OA\Schema(type="integer")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil detail",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=987),
     *                 @OA\Property(property="ci_id", type="integer", example=45),
     *                 @OA\Property(property="ci_name", type="string", example="CI Laptop 1"),
     *                 @OA\Property(property="status", type="string", example="deploying"),
     *                 @OA\Property(property="status_label", type="string", example="Sedang Deploy"),
     *                 @OA\Property(property="start_time", type="string", format="date-time", example="2025-12-09T08:05:00+00:00")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Target tidak ditemukan")
     * )
     */
    public function show(PatchJob $patch_job, PatchJobTarget $target)
    {
        if ($target->patch_job_id !== $patch_job->id) {
            return response()->json(['message' => 'Target tidak ditemukan untuk patch job ini.'], 404);
        }

        $target->load('ci');

        return response()->json([
            'success' => true,
            'data' => new PatchJobTargetResource($target),
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/patch-jobs/{patch_job}/targets/{target}/start",
     *     tags={"Patch Jobs"},
     *     summary="Mulai deployment untuk target",
     *     description="Menandai target sebagai 'deploying' dan menyimpan waktu mulai jika belum ada.",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="target", in="path", required=true, @OA\Schema(type="integer")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil memulai deployment",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Deployment untuk target telah dimulai."),
     *             @OA\Property(property="target", type="object")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Target tidak dalam status yang tepat")
     * )
     */
    public function start(PatchJob $patch_job, PatchJobTarget $target, Request $request)
    {
        if ($target->patch_job_id !== $patch_job->id) {
            return response()->json(['message' => 'Target tidak ditemukan untuk patch job ini.'], 404);
        }

        if ($target->status !== 'staged') {
            return response()->json(['message' => 'Target tidak dalam status yang tepat untuk dimulai.'], 403);
        }

        $target->update([
            'status' => 'deploying',
            'start_time' => $target->start_time ?? now(),
            'error_code' => null,
            'error_message' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Deployment untuk target telah dimulai.',
            'target' => new PatchJobTargetResource($target->fresh()->load('ci')),
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/patch-jobs/{patch_job}/targets/{target}/succeed",
     *     tags={"Patch Jobs"},
     *     summary="Tandai target berhasil",
     *     description="Menandai target sebagai 'succeeded' dan menyimpan waktu selesai.",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="target", in="path", required=true, @OA\Schema(type="integer")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil menandai berhasil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Target ditandai berhasil."),
     *             @OA\Property(property="target", type="object")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Target tidak dalam status yang tepat")
     * )
     */
    public function succeed(PatchJob $patch_job, PatchJobTarget $target)
    {
        if ($target->patch_job_id !== $patch_job->id) {
            return response()->json(['message' => 'Target tidak ditemukan untuk patch job ini.'], 404);
        }

        if (!in_array($target->status, ['deploying', 'awaiting_reboot'])) {
            return response()->json(['message' => 'Target tidak dalam status yang tepat.'], 403);
        }

        $target->update([
            'status' => 'succeeded',
            'end_time' => $target->end_time ?? now(),
            'error_code' => null,
            'error_message' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Target ditandai berhasil.',
            'target' => new PatchJobTargetResource($target->fresh()->load('ci')),
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/patch-jobs/{patch_job}/targets/{target}/fail",
     *     tags={"Patch Jobs"},
     *     summary="Tandai target gagal dan buat remediasi otomatis",
     *     description="Menandai target sebagai 'failed', menyimpan pesan error, dan membuat PatchRemediation jika belum ada.",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="target", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error_code", type="string", example="ERR_DISK_SPACE"),
     *             @OA\Property(property="error_message", type="string", example="Disk penuh saat menginstal patch. Space tersisa 1GB.")
     *         )
     *     ),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil menandai gagal dan membuat remediasi",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Status target berhasil diperbarui dan remediasi otomatis telah dibuat."),
     *             @OA\Property(property="target", type="object"),
     *             @OA\Property(property="remediation", type="object")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal")
     * )
     */
    public function fail(Request $request, PatchJob $patch_job, PatchJobTarget $target)
    {
        if ($target->patch_job_id !== $patch_job->id) {
            return response()->json(['message' => 'Target tidak ditemukan untuk patch job ini.'], 404);
        }

        $validated = $request->validate([
            'error_message' => 'required|string|max:500',
            'error_code' => 'nullable|string|max:50',
        ]);

        DB::transaction(function () use ($validated, $patch_job, $target, &$remediation) {
            $target->update([
                'status' => 'failed',
                'end_time' => $target->end_time ?? now(),
                'error_code' => $validated['error_code'] ?? null,
                'error_message' => $validated['error_message'],
            ]);

            // Create remediation if not exists
            $remediation = PatchRemediation::where('patch_job_id', $patch_job->id)
                ->where('ci_id', $target->ci_id)
                ->first();

            if (! $remediation) {
                $autoSuggestion = $this->generateAutoSuggestion($validated['error_code'] ?? null, $validated['error_message']);
                $remediation = PatchRemediation::create([
                    'patch_job_id' => $patch_job->id,
                    'ci_id' => $target->ci_id,
                    'error_code' => $validated['error_code'] ?? null,
                    'error_message' => $validated['error_message'],
                    'failed_at' => now(),
                    'status' => 'open',
                    'auto_suggestion' => $autoSuggestion,
                    'retry_count' => 0,
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Status target berhasil diperbarui dan remediasi otomatis telah dibuat.',
            'target' => new PatchJobTargetResource($target->fresh()->load('ci')),
            'remediation' => isset($remediation) ? $remediation : null,
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/patch-jobs/{patch_job}/remediations",
     *     tags={"Patch Remediations"},
     *     summary="Daftar remediasi untuk patch job",
     *     description="Menampilkan daftar remediasi dengan filter status, pagination, dan statistik.",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string", enum={"open","in_progress","resolved","closed"})),
     *     @OA\Parameter(name="retry_status", in="query", @OA\Schema(type="string", enum={"pending","success","failed"})),
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", example=15)),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil daftar remediasi",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="ci_id", type="integer", example=45),
     *                 @OA\Property(property="ci_name", type="string", example="CI Laptop 1"),
     *                 @OA\Property(property="ci_hostname", type="string", example="LAPTOP-001"),
     *                 @OA\Property(property="error_code", type="string", example="INCOMPATIBLE"),
     *                 @OA\Property(property="error_message", type="string", example="OS type 'windows' tidak sesuai dengan vendor 'linux'"),
     *                 @OA\Property(property="status", type="string", example="open"),
     *                 @OA\Property(property="status_label", type="string", example="Open"),
     *                 @OA\Property(property="status_badge_color", type="string", example="danger"),
     *                 @OA\Property(property="retry_count", type="integer", example=0),
     *                 @OA\Property(property="retry_status", type="string", example="pending"),
     *                 @OA\Property(property="retry_status_label", type="string", example="Pending"),
     *                 @OA\Property(property="failed_at_formatted", type="string", example="11/12/2025 10:30"),
     *                 @OA\Property(property="last_retry_at_formatted", type="string", example="N/A"),
     *                 @OA\Property(property="time_since_failure", type="string", example="3 hours ago"),
     *                 @OA\Property(property="auto_suggestion", type="string", example="Periksa dokumentasi patch untuk troubleshooting."),
     *                 @OA\Property(property="notes", type="string", nullable=true),
     *                 @OA\Property(property="handler_id", type="integer", nullable=true),
     *                 @OA\Property(property="handler_name", type="string", nullable=true)
     *             )),
     *             @OA\Property(property="pagination", type="object",
     *                 @OA\Property(property="total", type="integer", example=5),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="last_page", type="integer", example=1)
     *             ),
     *             @OA\Property(property="statistics", type="object",
     *                 @OA\Property(property="total", type="integer", example=5),
     *                 @OA\Property(property="open", type="integer", example=2),
     *                 @OA\Property(property="in_progress", type="integer", example=1),
     *                 @OA\Property(property="resolved", type="integer", example=1),
     *                 @OA\Property(property="closed", type="integer", example=1),
     *                 @OA\Property(property="retry_pending", type="integer", example=3),
     *                 @OA\Property(property="retry_success", type="integer", example=1),
     *                 @OA\Property(property="retry_failed", type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Patch job tidak ditemukan")
     * )
     */
    public function indexRemediations(PatchJob $patch_job, Request $request)
    {
        $query = PatchRemediation::where('patch_job_id', $patch_job->id)
            ->with(['configurationItem', 'handler']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('retry_status')) {
            $query->where('retry_status', $request->retry_status);
        }

        $perPage = $request->get('per_page', 15);
        $remediations = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Format data
        $data = $remediations->map(function ($remediation) {
            return [
                'id' => $remediation->id,
                'ci_id' => $remediation->ci_id,
                'ci_name' => $remediation->configurationItem->name ?? 'N/A',
                'ci_hostname' => $remediation->configurationItem->hostname ?? 'N/A',
                'error_code' => $remediation->error_code,
                'error_message' => $remediation->error_message,
                'status' => $remediation->status,
                'status_label' => $remediation->getStatusLabelAttribute(),
                'status_badge_color' => $remediation->getStatusBadgeColorAttribute(),
                'retry_count' => $remediation->retry_count,
                'retry_status' => $remediation->retry_status,
                'retry_status_label' => $remediation->getRetryStatusLabelAttribute(),
                'failed_at_formatted' => $remediation->getFormattedFailedAtAttribute(),
                'last_retry_at_formatted' => $remediation->getFormattedLastRetryAtAttribute(),
                'time_since_failure' => $remediation->getTimeSinceFailureAttribute(),
                'auto_suggestion' => $remediation->auto_suggestion,
                'notes' => $remediation->notes,
                'handler_id' => $remediation->handled_by,
                'handler_name' => $remediation->handler->name ?? null,
            ];
        });

        // Calculate statistics
        $allRemediations = PatchRemediation::where('patch_job_id', $patch_job->id)->get();
        $statistics = [
            'total' => $allRemediations->count(),
            'open' => $allRemediations->where('status', 'open')->count(),
            'in_progress' => $allRemediations->where('status', 'in_progress')->count(),
            'resolved' => $allRemediations->where('status', 'resolved')->count(),
            'closed' => $allRemediations->where('status', 'closed')->count(),
            'retry_pending' => $allRemediations->where('retry_status', 'pending')->count(),
            'retry_success' => $allRemediations->where('retry_status', 'success')->count(),
            'retry_failed' => $allRemediations->where('retry_status', 'failed')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'total' => $remediations->total(),
                'per_page' => $remediations->perPage(),
                'current_page' => $remediations->currentPage(),
                'last_page' => $remediations->lastPage(),
            ],
            'statistics' => $statistics,
        ], 200);
    }

    /**
     * @OA\Post(
     *     path="/api/patch-jobs/{patch_job}/remediations/{remediation}/retry",
     *     tags={"Patch Remediations"},
     *     summary="Retry patch dengan validasi vendor-to-os-type",
     *     description="Melakukan retry patch dengan validasi OS type sesuai vendor. Jika cocok, mark sebagai resolved dengan status code 200 dan success=true. Jika tidak cocok, juga return 200 dengan success=false (lihat field 'success' untuk membedakan outcome).",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="remediation", in="path", required=true, @OA\Schema(type="integer")),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Response OK - lihat field 'success' untuk menentukan apakah retry berhasil atau gagal. success=true: OS type cocok dan retry berhasil. success=false: OS type tidak cocok dan retry gagal.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", description="true jika retry berhasil (OS match), false jika gagal (OS mismatch)"),
     *             @OA\Property(property="message", type="string", example="Retry patch berhasil! OS type sesuai dengan vendor patch job."),
     *             @OA\Property(property="remediation", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="status", type="string", description="'resolved' jika success=true, 'in_progress' jika success=false"),
     *                 @OA\Property(property="retry_status", type="string", description="'success' jika success=true, 'failed' jika success=false"),
     *                 @OA\Property(property="retry_count", type="integer", example=1),
     *                 @OA\Property(property="error_message", type="string", nullable=true)
     *             ),
     *             @OA\Property(property="patch_target", type="object",
     *                 @OA\Property(property="id", type="integer", example=987),
     *                 @OA\Property(property="status", type="string", description="'succeeded' jika success=true, 'failed' jika success=false"),
     *                 @OA\Property(property="error_message", type="string", nullable=true)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Patch job atau remediation tidak ditemukan"),
     *     @OA\Response(response=403, description="Remediation tidak dapat di-retry (status=closed)")
     * )
     */
    public function retryRemediation(PatchJob $patch_job, PatchRemediation $remediation)
    {
        if ($remediation->patch_job_id !== $patch_job->id) {
            return response()->json(['message' => 'Remediation tidak ditemukan untuk patch job ini.'], 404);
        }

        if ($remediation->status === 'closed') {
            return response()->json(['message' => 'Remediation yang sudah ditutup tidak dapat di-retry.'], 403);
        }

        // Get patch job and CI
        $ci = $remediation->configurationItem;
        if (!$ci) {
            return response()->json(['message' => 'Configuration item tidak ditemukan.'], 404);
        }

        // Increment retry count
        $remediation->incrementRetryCount();

        // Vendor-to-OS-Type mapping
        $vendorToOsTypeMapping = [
            'windows' => ['windows'],
            'linux' => ['linux'],
            'third_party' => ['windows', 'linux', 'other'],
        ];

        // Check OS type compatibility
        $vendorFromPatch = strtolower($patch_job->vendor ?? '');
        $osTypeFromCI = strtolower($ci->os_type ?? '');

        $allowedOsTypes = $vendorToOsTypeMapping[$vendorFromPatch] ?? [];
        $osTypeMatches = in_array($osTypeFromCI, $allowedOsTypes);

        if ($osTypeMatches) {
            // Mark retry successful
            $remediation->markRetrySuccessful();

            // Update patch target
            PatchJobTarget::where('patch_job_id', $patch_job->id)
                ->where('ci_id', $remediation->ci_id)
                ->update([
                    'status' => 'succeeded',
                    'end_time' => now(),
                    'error_code' => null,
                    'error_message' => null,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Retry patch berhasil! OS type sesuai dengan vendor patch job. Target sekarang dalam status succeeded.',
                'remediation' => $remediation->fresh(),
                'patch_target' => PatchJobTarget::where('patch_job_id', $patch_job->id)
                    ->where('ci_id', $remediation->ci_id)
                    ->first(),
            ], 200);
        } else {
            // Mark retry failed
            $expectedOsTypesStr = implode(', ', $allowedOsTypes);
            $errorMessage = "OS type '{$osTypeFromCI}' tidak sesuai dengan vendor '{$vendorFromPatch}' dari patch job (expected: {$expectedOsTypesStr}).";
            $remediation->markRetryFailed($errorMessage);

            // Update patch target
            PatchJobTarget::where('patch_job_id', $patch_job->id)
                ->where('ci_id', $remediation->ci_id)
                ->update([
                    'status' => 'failed',
                    'error_message' => $errorMessage,
                ]);

            return response()->json([
                'success' => false,
                'message' => 'Retry patch gagal: OS type tidak sesuai dengan vendor patch job.',
                'remediation' => $remediation->fresh(),
                'patch_target' => PatchJobTarget::where('patch_job_id', $patch_job->id)
                    ->where('ci_id', $remediation->ci_id)
                    ->first(),
            ], 200);
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/patch-jobs/{patch_job}/remediations/{remediation}/status",
     *     tags={"Patch Remediations"},
     *     summary="Update status remediasi",
     *     description="Mengubah status remediasi dan assign handler jika diperlukan.",
     *     @OA\Parameter(name="patch_job", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="remediation", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", enum={"open","in_progress","resolved","closed"}, example="in_progress"),
     *             @OA\Property(property="notes", type="string", example="Waiting for device owner to verify OS type", nullable=true),
     *             @OA\Property(property="handled_by", type="integer", example=5, nullable=true)
     *         )
     *     ),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Status berhasil diupdate",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Status remediasi berhasil diupdate."),
     *             @OA\Property(property="remediation", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="ci_id", type="integer", example=45),
     *                 @OA\Property(property="ci_name", type="string", example="CI Laptop 1"),
     *                 @OA\Property(property="status", type="string", example="in_progress"),
     *                 @OA\Property(property="status_label", type="string", example="In Progress"),
     *                 @OA\Property(property="status_badge_color", type="string", example="warning"),
     *                 @OA\Property(property="retry_count", type="integer", example=0),
     *                 @OA\Property(property="retry_status", type="string", example="pending"),
     *                 @OA\Property(property="failed_at_formatted", type="string", example="11/12/2025 10:30"),
     *                 @OA\Property(property="error_code", type="string", example="INCOMPATIBLE"),
     *                 @OA\Property(property="error_message", type="string", example="OS type 'windows' tidak sesuai dengan vendor 'linux'"),
     *                 @OA\Property(property="notes", type="string", example="Waiting for device owner to verify OS type"),
     *                 @OA\Property(property="handler_id", type="integer", example=5),
     *                 @OA\Property(property="handler_name", type="string", example="Ahmad Suryanto"),
     *                 @OA\Property(property="handler_email", type="string", example="ahmad@example.com"),
     *                 @OA\Property(property="auto_suggestion", type="string", example="Periksa dokumentasi patch."),
     *                 @OA\Property(property="time_since_failure", type="string", example="4 hours ago"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Patch job atau remediation tidak ditemukan"),
     *     @OA\Response(response=422, description="Validasi gagal")
     * )
     */
    public function updateRemediationStatus(Request $request, PatchJob $patch_job, PatchRemediation $remediation)
    {
        if ($remediation->patch_job_id !== $patch_job->id) {
            return response()->json(['message' => 'Remediation tidak ditemukan untuk patch job ini.'], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'notes' => 'nullable|string|max:1000',
            'handled_by' => 'nullable|integer|exists:users,id',
        ]);

        $updateData = ['status' => $validated['status']];

        if ($request->filled('notes')) {
            $updateData['notes'] = $validated['notes'];
        }

        if ($request->filled('handled_by')) {
            $updateData['handled_by'] = $validated['handled_by'];
        }

        $remediation->update($updateData);
        $remediation->load(['configurationItem', 'handler']);

        $response = [
            'id' => $remediation->id,
            'ci_id' => $remediation->ci_id,
            'ci_name' => $remediation->configurationItem->name ?? 'N/A',
            'status' => $remediation->status,
            'status_label' => $remediation->getStatusLabelAttribute(),
            'status_badge_color' => $remediation->getStatusBadgeColorAttribute(),
            'retry_count' => $remediation->retry_count,
            'retry_status' => $remediation->retry_status,
            'failed_at_formatted' => $remediation->getFormattedFailedAtAttribute(),
            'error_code' => $remediation->error_code,
            'error_message' => $remediation->error_message,
            'notes' => $remediation->notes,
            'handler_id' => $remediation->handled_by,
            'handler_name' => $remediation->handler->name ?? null,
            'handler_email' => $remediation->handler->email ?? null,
            'auto_suggestion' => $remediation->auto_suggestion,
            'time_since_failure' => $remediation->getTimeSinceFailureAttribute(),
            'created_at' => $remediation->created_at,
            'updated_at' => $remediation->updated_at,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Status remediasi berhasil diupdate.',
            'remediation' => $response,
        ], 200);
    }

    /**
     * Simple auto-suggestion generator (copied from web controller logic patterns)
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

        if ($errorCode && isset($suggestions[$errorCode])) {
            return $suggestions[$errorCode];
        }

        $errorLower = strtolower($errorMessage ?: '');

        if (Str::contains($errorLower, 'access') || Str::contains($errorLower, 'permission')) {
            return 'Periksa hak akses dan permission pada sistem target.';
        }

        if (Str::contains($errorLower, 'disk') || Str::contains($errorLower, 'space')) {
            return 'Periksa ketersediaan disk space dan bersihkan jika perlu.';
        }

        if (Str::contains($errorLower, 'network') || Str::contains($errorLower, 'timeout')) {
            return 'Periksa koneksi network dan stabilitas jaringan.';
        }

        if (Str::contains($errorLower, 'service') || Str::contains($errorLower, 'process')) {
            return 'Restart service terkait atau periksa proses yang berjalan.';
        }

        return 'Periksa log detail dan dokumentasi patch untuk troubleshooting.';
    }
}
