<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Define API routes without leading slash so the RouteServiceProvider can prefix them
Route::post('login', [\App\Http\Controllers\API\Auth\LoginController::class, 'login']);
// Logout and refresh (token-based) endpoints
Route::post('logout', [\App\Http\Controllers\API\Auth\LoginController::class, 'logout']);
Route::post('refresh', [\App\Http\Controllers\API\Auth\LoginController::class, 'refresh']);
// Group all non-auth API routes behind an authorization middleware
use App\Http\Middleware\ForceJson;

Route::middleware([ForceJson::class, 'auth:api'])->group(function () {
    // Users API (CRUD)
    Route::get('users', [\App\Http\Controllers\API\UserController::class, 'index']);
    Route::get('users/{user}', [\App\Http\Controllers\API\UserController::class, 'show']);
    Route::post('users', [\App\Http\Controllers\API\UserController::class, 'store']);
    Route::patch('users/{user}/status', [\App\Http\Controllers\API\UserController::class, 'updateStatus']);
    // Use PATCH for partial updates (clients can send only the attributes they want to change)
    Route::patch('users/{user}', [\App\Http\Controllers\API\UserController::class, 'update']);
    Route::delete('users/{user}', [\App\Http\Controllers\API\UserController::class, 'destroy']);

    // Dinas API: list & detail
    Route::get('dinas', [\App\Http\Controllers\API\DinasController::class, 'index']);
    Route::get('dinas/{id}', [\App\Http\Controllers\API\DinasController::class, 'show']);
    // Change Management API: create, list, detail, process, approval, reject, schedule
    Route::post('change-managements', [\App\Http\Controllers\API\ChangeManagementController::class, 'store']);
    Route::get('change-managements', [\App\Http\Controllers\API\ChangeManagementController::class, 'index']);
    Route::get('change-managements/{id}', [\App\Http\Controllers\API\ChangeManagementController::class, 'show']);
    Route::get('change-managements/{id}/timeline', [\App\Http\Controllers\API\ChangeManagementController::class, 'getTimeline']);
    Route::post('change-managements/{id}/proses', [\App\Http\Controllers\API\ChangeManagementController::class, 'prosesRfc']);
    Route::post('change-managements/{id}/approve', [\App\Http\Controllers\API\ChangeManagementController::class, 'prosesApprovalBerjenjang']);
    Route::post('change-managements/{id}/reject', [\App\Http\Controllers\API\ChangeManagementController::class, 'tolak']);
    Route::post('change-managements/{id}/jadwalkan', [\App\Http\Controllers\API\ChangeManagementController::class, 'jadwalkan']);
    Route::post('change-managements/{id}/implemented', [\App\Http\Controllers\API\ChangeManagementController::class, 'implemented']);
    Route::post('change-managements/{id}/completed', [\App\Http\Controllers\API\ChangeManagementController::class, 'completed']);
    Route::post('change-managements/{id}/failed', [\App\Http\Controllers\API\ChangeManagementController::class, 'failed']);
    // Post-Implementation Review (Diskominfo)
    Route::post('change-managements/{id}/post-implementation-review', [\App\Http\Controllers\API\ChangeManagementController::class, 'storePostImplementationReview']);
    // Roles API: list & detail
    Route::get('roles', [\App\Http\Controllers\API\RoleController::class, 'index']);
    Route::get('roles/{id}', [\App\Http\Controllers\API\RoleController::class, 'show']);

    // Patch Job Auto-completion API
    Route::post('patch-jobs/auto-complete-expired', [\App\Http\Controllers\PatchJobController::class, 'autoCompleteExpiredJobs']);
    Route::get('patch-jobs/{id}/check-expired', [\App\Http\Controllers\PatchJobController::class, 'checkExpiredTargets']);
    // Patch Job statistics (API)
    Route::get('patch-jobs/stats', [\App\Http\Controllers\API\PatchJobController::class, 'getStats']);
    // Patch Job list for mobile
    Route::get('patch-jobs', [\App\Http\Controllers\API\PatchJobController::class, 'index']);
    // Create patch job (mobile)
    Route::post('patch-jobs', [\App\Http\Controllers\API\PatchJobController::class, 'store']);
    // Patch Job detail (mobile)
    Route::get('patch-jobs/{patch_job}', [\App\Http\Controllers\API\PatchJobController::class, 'show']);
    // Patch Job targets list (mobile)
    Route::get('patch-jobs/{patch_job}/targets', [\App\Http\Controllers\API\PatchJobController::class, 'targets']);
    // Patch Job targets aggregated stats
    Route::get('patch-jobs/{patch_job}/targets/stats', [\App\Http\Controllers\API\PatchJobController::class, 'targetStats']);

    // Patch Job target actions (mobile API)
    Route::get('patch-jobs/{patch_job}/targets/{target}', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'show']);
    Route::patch('patch-jobs/{patch_job}/targets/{target}/start', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'start']);
    Route::patch('patch-jobs/{patch_job}/targets/{target}/succeed', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'succeed']);
    Route::patch('patch-jobs/{patch_job}/targets/{target}/fail', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'fail']);

    // Patch Job Remediation APIs
    Route::get('patch-jobs/{patch_job}/remediations', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'indexRemediations']);
    Route::post('patch-jobs/{patch_job}/remediations/{remediation}/retry', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'retryRemediation']);
    Route::patch('patch-jobs/{patch_job}/remediations/{remediation}/status', [\App\Http\Controllers\API\PatchJobTargetApiController::class, 'updateRemediationStatus']);

    // Asset Mapping API
    Route::get('asset-mapping', [\App\Http\Controllers\API\AssetMappingController::class, 'index']);
    Route::get('asset-mapping/stats', [\App\Http\Controllers\API\AssetMappingController::class, 'stats']);
    // Candidate parents list (CIs with is_parent = true)
    Route::get('asset-mapping/parents', [\App\Http\Controllers\API\AssetMappingController::class, 'parents']);
    Route::get('asset-mapping/{id}', [\App\Http\Controllers\API\AssetMappingController::class, 'show']);
    Route::get('asset-mapping/{id}/graph', [\App\Http\Controllers\API\AssetMappingController::class, 'graph']);
    Route::post('asset-mapping/{id}/promote', [\App\Http\Controllers\API\AssetMappingController::class, 'promote']);
    Route::post('asset-mapping/{id}/demote', [\App\Http\Controllers\API\AssetMappingController::class, 'demote']);
    Route::post('asset-mapping/{id}/preview-reparent', [\App\Http\Controllers\API\AssetMappingController::class, 'previewReparent']);
    Route::post('asset-mapping/{id}/reparent', [\App\Http\Controllers\API\AssetMappingController::class, 'reparent']);

    // Configuration Items API
    // Inventarisasi Aset API (mobile)
    Route::get('inventarisasi-aset/stats', [\App\Http\Controllers\API\InventarisasiAsetController::class, 'stats']);
    Route::get('inventarisasi-aset', [\App\Http\Controllers\API\InventarisasiAsetController::class, 'index']);
    Route::get('inventarisasi-aset/{asset}', [\App\Http\Controllers\API\InventarisasiAsetController::class, 'show']);
    Route::put('inventarisasi-aset/{asset}', [\App\Http\Controllers\API\InventarisasiAsetController::class, 'update']);

    Route::get('configuration-items', [\App\Http\Controllers\API\ConfigurationItemController::class, 'index']);
    Route::get('configuration-items/search', [\App\Http\Controllers\API\ConfigurationItemController::class, 'search']);
    Route::post('configuration-items', [\App\Http\Controllers\API\ConfigurationItemController::class, 'store']);
    Route::get('configuration-items/{assetId}', [\App\Http\Controllers\API\ConfigurationItemController::class, 'show']);
    Route::put('configuration-items/{assetId}', [\App\Http\Controllers\API\ConfigurationItemController::class, 'update']);
    Route::post('configuration-items/{assetId}/maintenance', [\App\Http\Controllers\API\ConfigurationItemController::class, 'recordMaintenance']);
    Route::post('configuration-items/{assetId}/start-maintenance', [\App\Http\Controllers\API\ConfigurationItemController::class, 'startMaintenance']);
    Route::post('configuration-items/{assetId}/end-maintenance', [\App\Http\Controllers\API\ConfigurationItemController::class, 'endMaintenance']);

    // Vendor routes (Protected - CRUD)
    Route::get('/vendors', 'App\Http\Controllers\API\VendorController@index');
    Route::get('/vendors/{id}', 'App\Http\Controllers\API\VendorController@show');

    Route::get('/lokasi', 'App\Http\Controllers\API\LokasiController@index');
    Route::get('/lokasi/{id}', 'App\Http\Controllers\API\LokasiController@show');

    Route::get('/sub-kategori/', 'App\Http\Controllers\API\SubKategoriController@index');
    Route::get('/sub-kategori/{subKategori}', 'App\Http\Controllers\API\SubKategoriController@show');
});
