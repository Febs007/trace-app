<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HakaksesController;
use App\Http\Controllers\ExampleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\ChangeCalendarController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

Route::get('/', function () {
    // If user already authenticated, redirect to home/dashboard
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return view('auth.login');
});

Auth::routes();

// Ensure password reset routes are explicitly available (safe override of defaults)
// GET: show request form, POST: send reset link
Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])
    ->name('password.request');
Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->name('password.email');

// OTP verification & reset flow
Route::get('/password/verify', [ForgotPasswordController::class, 'showOtpForm'])
    ->name('password.verify');
Route::post('/password/verify', [ForgotPasswordController::class, 'verifyOtp'])
    ->name('password.verify.post');

// Resend OTP (from verify page)
Route::post('/password/resend', [ForgotPasswordController::class, 'resendOtp'])
    ->name('password.resend');

Route::get('/password/reset/new', [ForgotPasswordController::class, 'showResetForm'])
    ->name('password.reset.form');
Route::post('/password/reset/new', [ForgotPasswordController::class, 'resetPassword'])
    ->name('password.reset.confirm');

Route::middleware(['auth', 'ensureActive'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/change-password', [ProfileController::class, 'changepassword'])->name('profile.change-password');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/blank-page', [HomeController::class, 'blank'])->name('blank');

    Route::get('/hakakses', [HakaksesController::class, 'index'])->name('hakakses.index')->middleware('superadmin');
    Route::get('/hakakses/edit/{id}', [HakaksesController::class, 'edit'])->name('hakakses.edit')->middleware('superadmin');
    Route::put('/hakakses/update/{id}', [HakaksesController::class, 'update'])->name('hakakses.update')->middleware('superadmin');
    Route::delete('/hakakses/delete/{id}', [HakaksesController::class, 'destroy'])->name('hakakses.delete')->middleware('superadmin');

    // User Management (diskominfo and auditor)
    Route::resource('users', UserController::class)->middleware('roles:diskominfo,auditor');

    Route::get('/table-example', [ExampleController::class, 'table'])->name('table.example');
    Route::get('/clock-example', [ExampleController::class, 'clock'])->name('clock.example');
    Route::get('/chart-example', [ExampleController::class, 'chart'])->name('chart.example');
    Route::get('/form-example', [ExampleController::class, 'form'])->name('form.example');
    Route::get('/map-example', [ExampleController::class, 'map'])->name('map.example');
    Route::get('/calendar-example', [ExampleController::class, 'calendar'])->name('calendar.example');
    Route::get('/gallery-example', [ExampleController::class, 'gallery'])->name('gallery.example');
    Route::get('/todo-example', [ExampleController::class, 'todo'])->name('todo.example');
    Route::get('/contact-example', [ExampleController::class, 'contact'])->name('contact.example');
    Route::get('/faq-example', [ExampleController::class, 'faq'])->name('faq.example');
    Route::get('/news-example', [ExampleController::class, 'news'])->name('news.example');
    Route::get('/about-example', [ExampleController::class, 'about'])->name('about.example');

    // Change Management UI (index + detail). Uses seeded RFCs.
    Route::get('/change-managements', [App\Http\Controllers\ChangeManagementController::class, 'index'])
        ->name('change_managements.index');
    // Asset mapping / dependency mapping (CMDB)
    Route::get('/pemetaan-aset', [App\Http\Controllers\AssetMappingController::class, 'index'])->name('assets.index');
    Route::get('/pemetaan-aset/{id}', [App\Http\Controllers\AssetMappingController::class, 'show'])->name('assets.show');
    Route::get('/pemetaan-aset/{id}/graph', [App\Http\Controllers\AssetMappingController::class, 'graph'])->name('assets.graph');
    Route::post('/pemetaan-aset/{id}/reparent/preview', [App\Http\Controllers\AssetMappingController::class, 'preview'])->name('assets.reparent.preview');
    Route::post('/pemetaan-aset/{id}/reparent', [App\Http\Controllers\AssetMappingController::class, 'reparent'])->name('assets.reparent.apply');
    // Promote an AssetBarang to be a parent (set is_parent = 1) or demote it (set is_parent = 0)
    Route::post('/pemetaan-aset/{id}/promote', [App\Http\Controllers\AssetMappingController::class, 'promote'])->name('assets.promote');
    Route::post('/pemetaan-aset/{id}/demote', [App\Http\Controllers\AssetMappingController::class, 'demote'])->name('assets.demote');
    Route::get('/change-managements/{id}', [App\Http\Controllers\ChangeManagementController::class, 'show'])
        ->name('change_managements.show');
    // Route untuk memproses RFC (button di UI)
    Route::post('/change-managements/{id}/proses', [App\Http\Controllers\ChangeManagementController::class, 'prosesRfc'])
        ->name('change_managements.proses');
    // Approve / Reject actions for RFC (web)
    Route::post('/change-managements/{id}/proses-approval', [App\Http\Controllers\ChangeManagementController::class, 'prosesApprovalBerjenjang'])
        ->name('change_managements.prosesApprovalBerjenjang');
    Route::post('/change-managements/{id}/jadwalkan', [App\Http\Controllers\ChangeManagementController::class, 'jadwalkan'])
        ->name('change_managements.jadwalkan');
    // Post-Implementation Review submission (web)
    Route::post('/change-managements/{id}/post-implementation-review', [App\Http\Controllers\ChangeManagementController::class, 'storePostImplementationReview'])
        ->name('change_managements.postImplementationReview');
    Route::post('/change-managements/{id}/tolak', [App\Http\Controllers\ChangeManagementController::class, 'tolak'])
        ->name('change_managements.tolak');

    // Change Calendar module
    Route::get('/change-calendar', [ChangeCalendarController::class, 'index'])->name('change_calendar.index');
    Route::get('/change-calendar/events', [ChangeCalendarController::class, 'events'])->name('change_calendar.events');
    Route::post('/change-calendar', [ChangeCalendarController::class, 'store'])->name('change_calendar.store');

    // Configuration Items Management
    Route::get('/configuration-items', [App\Http\Controllers\ConfigurationItemController::class, 'index'])
        ->name('configuration-items.index');
    Route::get('/configuration-items/{asset}', [App\Http\Controllers\ConfigurationItemController::class, 'show'])
        ->name('configuration-items.show');
    Route::get('/configuration-items/{asset}/create', [App\Http\Controllers\ConfigurationItemController::class, 'create'])
        ->name('configuration-items.create');
    Route::post('/configuration-items', [App\Http\Controllers\ConfigurationItemController::class, 'store'])
        ->name('configuration-items.store');
    Route::get('/configuration-items/{asset}/edit', [App\Http\Controllers\ConfigurationItemController::class, 'edit'])
        ->name('configuration-items.edit');
    Route::put('/configuration-items/{asset}', [App\Http\Controllers\ConfigurationItemController::class, 'update'])
        ->name('configuration-items.update');
    Route::post('/configuration-items/{asset}/maintenance', [App\Http\Controllers\ConfigurationItemController::class, 'maintenance'])
        ->name('configuration-items.maintenance');
    Route::post('/configuration-items/{asset}/start-maintenance', [App\Http\Controllers\ConfigurationItemController::class, 'startMaintenance'])
        ->name('configuration-items.start-maintenance');
    Route::post('/configuration-items/{asset}/end-maintenance', [App\Http\Controllers\ConfigurationItemController::class, 'endMaintenance'])
        ->name('configuration-items.end-maintenance');

    // Inventarisasi Aset Management
    Route::get('/inventarisasi-aset', [App\Http\Controllers\InventarisasiAsetController::class, 'index'])
        ->name('inventarisasi-aset.index');
    Route::get('/inventarisasi-aset/{asset}', [App\Http\Controllers\InventarisasiAsetController::class, 'show'])
        ->name('inventarisasi-aset.show');
    Route::get('/inventarisasi-aset/{asset}/edit', [App\Http\Controllers\InventarisasiAsetController::class, 'edit'])
        ->name('inventarisasi-aset.edit');
    Route::put('/inventarisasi-aset/{asset}', [App\Http\Controllers\InventarisasiAsetController::class, 'update'])
        ->name('inventarisasi-aset.update');

    // Patch Management Routes
    Route::get('/patch-management', [App\Http\Controllers\PatchJobController::class, 'dashboard'])
        ->name('patch-jobs.dashboard');
    Route::get('/patch-management/trend-data', [App\Http\Controllers\PatchJobController::class, 'getTrendDataAjax'])
        ->name('patch-jobs.trend-data');
    Route::get('/patch-management/active-stats', [App\Http\Controllers\PatchJobController::class, 'getActiveStats'])
        ->name('patch-jobs.active-stats');

    // Patch Compliance Report Routes
    Route::get('/patch-management/compliance-report', [App\Http\Controllers\PatchJobController::class, 'complianceReport'])
        ->name('patch-jobs.compliance-report');
    Route::get('/patch-management/compliance-report/export-pdf', [App\Http\Controllers\PatchJobController::class, 'exportCompliancePDF'])
        ->name('patch-jobs.compliance-report.export-pdf');
    Route::get('/patch-management/compliance-report/export-csv', [App\Http\Controllers\PatchJobController::class, 'exportComplianceCSV'])
        ->name('patch-jobs.compliance-report.export-csv');

    Route::resource('patch-jobs', App\Http\Controllers\PatchJobController::class);

    // Custom Patch Job Actions
    Route::post('/patch-jobs/{patchJob}/start', [App\Http\Controllers\PatchJobController::class, 'start'])
        ->name('patch-jobs.start');
    Route::post('/patch-jobs/{patchJob}/pause', [App\Http\Controllers\PatchJobController::class, 'pause'])
        ->name('patch-jobs.pause');
    Route::post('/patch-jobs/{patchJob}/resume', [App\Http\Controllers\PatchJobController::class, 'resume'])
        ->name('patch-jobs.resume');
    Route::post('/patch-jobs/{patchJob}/rollback', [App\Http\Controllers\PatchJobController::class, 'rollback'])
        ->name('patch-jobs.rollback');

    // Patch Job Target Management
    Route::get('/patch-jobs/{patchJob}/targets', [App\Http\Controllers\PatchJobTargetController::class, 'index'])
        ->name('patch-job-targets.index');
    Route::get('/patch-jobs/{patchJob}/targets/{target}', [App\Http\Controllers\PatchJobTargetController::class, 'show'])
        ->name('patch-job-targets.show');

    // Target Actions
    Route::post('/patch-jobs/{patchJob}/targets/{target}/start-deployment', [App\Http\Controllers\PatchJobTargetController::class, 'startDeployment'])
        ->name('patch-job-targets.start-deployment');
    Route::post('/patch-jobs/{patchJob}/targets/{target}/retry', [App\Http\Controllers\PatchJobTargetController::class, 'retry'])
        ->name('patch-job-targets.retry');
    Route::post('/patch-jobs/{patchJob}/targets/{target}/mark-awaiting-reboot', [App\Http\Controllers\PatchJobTargetController::class, 'markAwaitingReboot'])
        ->name('patch-job-targets.mark-awaiting-reboot');
    Route::post('/patch-jobs/{patchJob}/targets/{target}/mark-succeeded', [App\Http\Controllers\PatchJobTargetController::class, 'markSucceeded'])
        ->name('patch-job-targets.mark-succeeded');
    Route::post('/patch-jobs/{patchJob}/targets/{target}/mark-failed', [App\Http\Controllers\PatchJobTargetController::class, 'markFailed'])
        ->name('patch-job-targets.mark-failed');
    Route::post('/patch-jobs/{patchJob}/targets/{target}/update-status', [App\Http\Controllers\PatchJobTargetController::class, 'updateStatus'])
        ->name('patch-job-targets.update-status');

    // Batch Operations
    Route::post('/patch-jobs/{patchJob}/start-next-batch', [App\Http\Controllers\PatchJobTargetController::class, 'startNextBatch'])
        ->name('patch-job-targets.start-next-batch');
    Route::post('/patch-jobs/{patchJob}/targets/bulk-update-status', [App\Http\Controllers\PatchJobTargetController::class, 'bulkUpdateStatus'])
        ->name('patch-job-targets.bulk-update-status');

    // Status and Export
    Route::get('/patch-jobs/{patchJob}/targets/status', [App\Http\Controllers\PatchJobTargetController::class, 'getStatus'])
        ->name('patch-job-targets.get-status');

    // Auto-completion Routes
    Route::post('/patch-jobs/auto-complete-expired', [App\Http\Controllers\PatchJobController::class, 'autoCompleteExpiredJobs'])
        ->name('patch-jobs.auto-complete-expired');
    Route::get('/patch-jobs/{id}/check-expired', [App\Http\Controllers\PatchJobController::class, 'checkExpiredTargets'])
        ->name('patch-jobs.check-expired');

    // Patch Remediation Routes
    Route::post('/patch-jobs/{patchJob}/targets/{target}/create-remediation', [App\Http\Controllers\PatchJobController::class, 'createRemediation'])
        ->name('patch-jobs.create-remediation');
    Route::put('/patch-jobs/{patchJob}/remediations/{remediation}', [App\Http\Controllers\PatchJobController::class, 'updateRemediation'])
        ->name('patch-jobs.update-remediation');
    Route::post('/patch-jobs/{patchJob}/remediations/{remediation}/retry', [App\Http\Controllers\PatchJobController::class, 'retryPatch'])
        ->name('patch-jobs.retry-patch');
    Route::get('/patch-jobs/{patchJob}/remediations', [App\Http\Controllers\PatchJobController::class, 'getRemediations'])
        ->name('patch-jobs.get-remediations');
    Route::post('/patch-jobs/{patchJob}/auto-create-remediations', [App\Http\Controllers\PatchJobController::class, 'autoCreateRemediations'])
        ->name('patch-jobs.auto-create-remediations');

    // Configuration Items Search (for patch management)
    Route::get('/configuration-items/search', [App\Http\Controllers\ConfigurationItemController::class, 'search'])
        ->name('configuration-items.search');
});


// Route::get('/api-docs/', function () {
//     return response()->file(storage_path('api-docs/api-docs.json'));
// });

// use Illuminate\Support\Facades\Route;

Route::get('/api-docs/openapi.json', function () {
    $path = storage_path('api-docs/api-docs.json');
    return response()->file($path, [
        'Content-Type' => 'application/json'
    ]);
});

Route::get('/documentation', function () {
    return view('docs');
});

// Export Patch Job to PDF
Route::get('/export-patch-job/{id}', function ($id) {
    $patchJob = App\Models\PatchJob::findOrFail($id);
    $patchJob->load(['targets.ci', 'prerequisitePatch', 'dependentPatches']);

    // Calculate target statistics
    $targetStats = [
        'total' => $patchJob->targets->count(),
        'staged' => $patchJob->targets->where('status', 'staged')->count(),
        'deploying' => $patchJob->targets->where('status', 'deploying')->count(),
        'awaiting_reboot' => $patchJob->targets->where('status', 'awaiting_reboot')->count(),
        'succeeded' => $patchJob->targets->where('status', 'succeeded')->count(),
        'failed' => $patchJob->targets->where('status', 'failed')->count(),
    ];

    $pdf = PDF::loadView('patch-management.exports.patch-job-pdf', compact('patchJob', 'targetStats'));

    // Set paper size and orientation
    $pdf->setPaper('A4', 'portrait');

    $filename = "patch_job_report_{$patchJob->patch_name}_{$patchJob->id}_" . now()->format('Y-m-d_H-i-s') . '.pdf';

    return $pdf->download($filename);
})->middleware('auth')->name('patch-jobs.export-pdf');
