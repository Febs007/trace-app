<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ProcessAutomaticPatchDeployment;
use App\Models\PatchJobTarget;
use App\Models\PatchJob;
use App\Models\ConfigurationItem;

class TestAutomaticPatchProcessing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'patch:test-auto-processing {--dry-run : Show what would be processed without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test automatic patch deployment processing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Testing Automatic Patch Deployment Processing');
        $this->line('================================================');

        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
            $this->line('');
        }

        // Show current statistics
        $this->showCurrentStats();

        // Show targets that would be processed
        $this->showTargetsToProcess();

        if (!$dryRun) {
            $this->line('');
            if ($this->confirm('Do you want to run the automatic processing job?')) {
                $this->info('Running automatic patch deployment processing...');

                try {
                    // Run the job synchronously instead of dispatching to queue
                    $job = new ProcessAutomaticPatchDeployment();
                    $job->handle();
                    $this->info('✅ Job executed successfully');
                } catch (\Exception $e) {
                    $this->error('❌ Error dispatching job: ' . $e->getMessage());
                }
            } else {
                $this->info('Processing cancelled');
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Show current patch deployment statistics
     */
    private function showCurrentStats()
    {
        $this->info('📊 Current Patch Deployment Statistics:');

        $totalTargets = PatchJobTarget::count();
        $deployingTargets = PatchJobTarget::where('status', 'deploying')->count();
        $succeededTargets = PatchJobTarget::where('status', 'succeeded')->count();
        $failedTargets = PatchJobTarget::where('status', 'failed')->count();

        $this->table(
            ['Status', 'Count'],
            [
                ['Total Targets', $totalTargets],
                ['Deploying', $deployingTargets],
                ['Succeeded', $succeededTargets],
                ['Failed', $failedTargets],
            ]
        );
    }

    /**
     * Show targets that would be processed by the automatic job
     */
    private function showTargetsToProcess()
    {
        $this->line('');
        $this->info('🎯 Patch jobs and targets that would be processed:');

        $now = now('Asia/Jakarta'); // GMT+7

        // Get expired patch jobs (same logic as in the job)
        $expiredPatchJobs = PatchJob::with(['targets.ci'])
            ->where('end_time', '<=', $now)
            ->whereHas('targets', function ($query) {
                $query->whereIn('status', ['staged', 'deploying', 'awaiting_reboot']);
            })
            ->get();

        if ($expiredPatchJobs->isEmpty()) {
            $this->warn('No expired patch jobs with incomplete targets found');
            return;
        }

        $tableData = [];
        $totalSucceed = 0;
        $totalFail = 0;

        foreach ($expiredPatchJobs as $patchJob) {
            $incompleteTargets = $patchJob->targets()
                ->whereIn('status', ['staged', 'deploying', 'awaiting_reboot'])
                ->get();

            foreach ($incompleteTargets as $target) {
                $ci = $target->ci;

                $result = 'FAIL'; // Default to fail
                $reason = 'Never started';

                if ($target->status === 'staged') {
                    $result = 'FAIL';
                    $reason = 'Never started';
                    $totalFail++;
                } else {
                    // Check compatibility for deploying/awaiting targets
                    $isCompatible = $ci ? $this->checkVendorOsCompatibility($patchJob->vendor, $ci->os_type) : false;
                    if ($isCompatible) {
                        $result = 'SUCCESS';
                        $reason = 'Compatible';
                        $totalSucceed++;
                    } else {
                        $result = 'FAIL';
                        $reason = 'Incompatible';
                        $totalFail++;
                    }
                }

                $tableData[] = [
                    $target->id,
                    $patchJob->patch_name,
                    $ci ? $ci->name : 'N/A',
                    $patchJob->vendor,
                    $ci ? $ci->os_type : 'N/A',
                    $target->status,
                    $result,
                    $reason,
                    $patchJob->end_time->setTimezone('Asia/Jakarta')->format('d/m H:i'),
                ];
            }
        }

        $this->table(
            ['Target ID', 'Patch Name', 'CI Name', 'Vendor', 'OS Type', 'Status', 'Result', 'Reason', 'Deadline'],
            $tableData
        );

        $this->line('');
        $this->info("Summary: {$totalSucceed} will succeed, {$totalFail} will fail");
        $this->info("Current time (GMT+7): " . $now->format('d/m/Y H:i:s'));
    }



    /**
     * Check vendor-OS compatibility (same logic as job)
     */
    private function checkVendorOsCompatibility(string $vendor, ?string $osType): bool
    {
        $vendor = strtolower($vendor);
        $osType = strtolower($osType);

        return match ($vendor) {
            'windows' => $osType === ConfigurationItem::OS_TYPE_WINDOWS,
            'linux' => $osType === ConfigurationItem::OS_TYPE_LINUX,
            'third_party' => true,
            default => false,
        };
    }
}
