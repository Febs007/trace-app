<?php

namespace App\Jobs;

use App\Models\PatchJob;
use App\Models\PatchJobTarget;
use App\Models\PatchRemediation;
use App\Models\ConfigurationItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessAutomaticPatchDeployment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Starting automatic patch deployment processing');

        try {
            // Get all patch jobs that have reached their end_time deadline
            $expiredPatchJobs = $this->getExpiredPatchJobs();

            Log::info('Found ' . $expiredPatchJobs->count() . ' expired patch jobs');

            foreach ($expiredPatchJobs as $patchJob) {
                $this->processPatchJobDeadline($patchJob);
            }

            Log::info('Automatic patch deployment processing completed');
        } catch (\Exception $e) {
            Log::error('Error in automatic patch deployment processing: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get patch jobs that have reached their end_time deadline
     */
    private function getExpiredPatchJobs()
    {
        $now = now('Asia/Jakarta'); // GMT+7 timezone

        return PatchJob::with(['targets.ci'])
            ->where('end_time', '<=', $now)
            ->whereHas('targets', function ($query) {
                $query->whereIn('status', ['staged', 'deploying', 'awaiting_reboot']);
            })
            ->get();
    }

    /**
     * Process patch job that has reached its deadline
     */
    private function processPatchJobDeadline(PatchJob $patchJob): void
    {
        try {
            DB::beginTransaction();

            Log::info("Processing expired patch job {$patchJob->id} - {$patchJob->patch_name}");

            // Get all incomplete targets (staged, deploying, awaiting_reboot)
            $incompleteTargets = $patchJob->targets()
                ->whereIn('status', ['staged', 'deploying', 'awaiting_reboot'])
                ->get();

            Log::info("Found {$incompleteTargets->count()} incomplete targets for patch job {$patchJob->id}");

            foreach ($incompleteTargets as $target) {
                $this->processExpiredTarget($target);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error processing patch job {$patchJob->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process individual target that has expired based on patch job deadline
     */
    private function processExpiredTarget(PatchJobTarget $target): void
    {
        $patchJob = $target->patchJob;
        $ci = $target->ci;

        Log::info("Processing expired target {$target->id} - Status: {$target->status}, CI: {$ci->name}");

        // For targets that are still staged (never started)
        if ($target->status === 'staged') {
            $errorMessage = "Deployment tidak dimulai sebelum deadline patch job berakhir pada " .
                $patchJob->end_time->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . " WIB";

            $target->markAsFailed('ERR_DEADLINE_EXPIRED', $errorMessage);
            $this->createAutoRemediation($target, $errorMessage, 'ERR_DEADLINE_EXPIRED');

            Log::info("Target {$target->id} marked as failed - never started before deadline");
        }
        // For targets that are deploying or awaiting reboot
        else {
            // Check vendor-OS compatibility for final status determination
            $isCompatible = $this->checkVendorOsCompatibility($patchJob->vendor, $ci->os_type);

            if ($isCompatible) {
                // Mark as succeeded since it's compatible combination
                $target->markAsSucceeded();
                Log::info("Target {$target->id} marked as succeeded - compatible vendor-OS at deadline");
            } else {
                // Mark as failed due to incompatibility
                $errorMessage = $this->generateIncompatibilityErrorMessage($patchJob->vendor, $ci->os_type) .
                    " Patch job berakhir pada " .
                    $patchJob->end_time->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . " WIB.";

                $target->markAsFailed('ERR_VENDOR_OS_INCOMPATIBLE', $errorMessage);
                $this->createAutoRemediation($target, $errorMessage, 'ERR_VENDOR_OS_INCOMPATIBLE');

                Log::info("Target {$target->id} marked as failed - incompatible vendor-OS at deadline");
            }
        }
    }

    /**
     * Check vendor-OS compatibility based on business rules
     */
    private function checkVendorOsCompatibility(string $vendor, ?string $osType): bool
    {
        // Convert to lowercase for consistent comparison
        $vendor = strtolower($vendor);
        $osType = strtolower($osType);

        return match ($vendor) {
            'windows' => $osType === ConfigurationItem::OS_TYPE_WINDOWS,
            'linux' => $osType === ConfigurationItem::OS_TYPE_LINUX,
            'third_party' => true, // Third-party vendors support all OS types
            default => false, // Unknown vendors are incompatible
        };
    }

    /**
     * Generate error message for incompatible vendor-OS combinations
     */
    private function generateIncompatibilityErrorMessage(string $vendor, ?string $osType): string
    {
        $vendorName = ucfirst($vendor);
        $osName = $osType ? ucfirst($osType) : 'Unknown';

        return "Patch vendor '{$vendorName}' is not compatible with OS type '{$osName}'. " .
            "This patch can only be deployed to " .
            ($vendor === 'windows' ? 'Windows systems' : ($vendor === 'linux' ? 'Linux systems' : ($vendor === 'third_party' ? 'all systems' : 'compatible systems'))) . ".";
    }

    /**
     * Create automatic remediation for failed target
     */
    private function createAutoRemediation(PatchJobTarget $target, string $errorMessage, string $errorCode = 'ERR_VENDOR_OS_INCOMPATIBLE'): void
    {
        // Check if remediation already exists
        $existingRemediation = PatchRemediation::where('patch_job_id', $target->patch_job_id)
            ->where('ci_id', $target->ci_id)
            ->first();

        if ($existingRemediation) {
            Log::info("Remediation already exists for target {$target->id}");
            return;
        }

        // Generate auto suggestion based on error type
        if ($errorCode === 'ERR_DEADLINE_EXPIRED') {
            $autoSuggestion = $this->generateDeadlineAutoSuggestion();
        } else {
            $autoSuggestion = $this->generateVendorOsAutoSuggestion($target->patchJob->vendor, $target->ci->os_type);
        }

        PatchRemediation::create([
            'patch_job_id' => $target->patch_job_id,
            'ci_id' => $target->ci_id,
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
            'failed_at' => now(),
            'status' => 'open',
            'auto_suggestion' => $autoSuggestion,
            'retry_count' => 0,
            'created_by' => null, // System generated
        ]);

        Log::info("Auto-remediation created for target {$target->id}");
    }

    /**
     * Generate auto suggestion for deadline expiration
     */
    private function generateDeadlineAutoSuggestion(): string
    {
        return "1. Pastikan deployment dimulai sebelum end_time patch job\n" .
            "2. Koordinasi dengan tim untuk memulai deployment lebih awal\n" .
            "3. Pertimbangkan untuk extend end_time jika memungkinkan\n" .
            "4. Set reminder atau automation untuk start deployment\n" .
            "5. Review jadwal patch job untuk menghindari bentrok waktu";
    }

    /**
     * Generate auto suggestion for vendor-OS incompatibility
     */
    private function generateVendorOsAutoSuggestion(string $vendor, ?string $osType): string
    {
        $vendorName = ucfirst($vendor);
        $osName = $osType ? ucfirst($osType) : 'Unknown';

        // Check if this is a deadline failure
        if (str_contains($errorMessage, 'tidak dimulai sebelum deadline')) {
            return "1. Pastikan deployment dimulai sebelum end_time patch job\n" .
                "2. Koordinasi dengan tim untuk memulai deployment lebih awal\n" .
                "3. Pertimbangkan untuk extend end_time jika memungkinkan\n" .
                "4. Set reminder atau automation untuk start deployment\n" .
                "5. Review jadwal patch job untuk menghindari bentrok waktu";
        }

        $suggestions = [
            'windows' => [
                'linux' => "1. Verifikasi bahwa patch ini memang untuk sistem Windows\n2. Jika patch salah, ganti dengan patch yang sesuai untuk Linux\n3. Jika CI salah dikategorikan, update OS type CI menjadi Windows\n4. Pertimbangkan untuk exclude CI ini dari patch job Windows",
                'other' => "1. Verifikasi OS type dari CI ini\n2. Update OS type menjadi 'windows' jika memang sistem Windows\n3. Jika bukan Windows, exclude dari patch job ini\n4. Gunakan patch yang sesuai dengan OS yang tepat"
            ],
            'linux' => [
                'windows' => "1. Verifikasi bahwa patch ini memang untuk sistem Linux\n2. Jika patch salah, ganti dengan patch yang sesuai untuk Windows\n3. Jika CI salah dikategorikan, update OS type CI menjadi Linux\n4. Pertimbangkan untuk exclude CI ini dari patch job Linux",
                'other' => "1. Verifikasi OS type dari CI ini\n2. Update OS type menjadi 'linux' jika memang sistem Linux\n3. Jika bukan Linux, exclude dari patch job ini\n4. Gunakan patch yang sesuai dengan OS yang tepat"
            ],
            'third_party' => [
                // Third-party should be compatible with all, this shouldn't happen
                'windows' => "Patch third-party seharusnya kompatibel dengan semua OS. Periksa konfigurasi patch job.",
                'linux' => "Patch third-party seharusnya kompatibel dengan semua OS. Periksa konfigurasi patch job.",
                'other' => "Patch third-party seharusnya kompatibel dengan semua OS. Periksa konfigurasi patch job."
            ]
        ];

        return $suggestions[strtolower($vendor)][strtolower($osType ?? 'other')] ??
            "1. Verifikasi kompatibilitas antara patch vendor '$vendorName' dan OS type '$osName'\n" .
            "2. Update konfigurasi CI atau patch job sesuai dengan spesifikasi yang benar\n" .
            "3. Exclude CI yang tidak kompatibel dari patch job ini\n" .
            "4. Konsultasi dokumentasi vendor untuk kompatibilitas OS";
    }
}
