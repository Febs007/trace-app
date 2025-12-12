<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\ProcessAutomaticPatchDeployment;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule automatic patch deployment processing
Schedule::job(new ProcessAutomaticPatchDeployment)
    ->everyMinute()
    ->name('process-automatic-patch-deployment')
    ->description('Process automatic patch deployment status based on vendor-OS compatibility')
    ->withoutOverlapping();
