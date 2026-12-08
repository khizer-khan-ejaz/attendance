<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\RequestsController;
use App\Http\Controllers\Employee\AttendanceController as BiometricController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module 19/20 - REST API for the mobile PWA and third-party integrations.
| Authenticated via Laravel Sanctum bearer tokens (POST /api/login to obtain one).
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

// Biometric devices post here directly (secured by X-Webhook-Secret, see BiometricSecretMiddleware)
Route::post('/biometric/webhook', [BiometricController::class, 'biometricWebhook'])->middleware('biometric.secret');

// Module 19/20 - Employee add/update for third-party systems (secured by X-Api-Key, see ApiKeyMiddleware).
// Accepts a single employee object or an "employees" batch; upserts on employee_id.
Route::middleware('api.key')->prefix('integration')->group(function () {
    Route::post('/employees', [EmployeeController::class, 'upsert']);
    Route::get('/employees/{employeeId}', [EmployeeController::class, 'show']);

    Route::post('/designations', [\App\Http\Controllers\Api\DesignationController::class, 'upsert']);
    Route::post('/categories', [\App\Http\Controllers\Api\CategoryController::class, 'upsert']);
    Route::post('/departments', [\App\Http\Controllers\Api\DepartmentController::class, 'upsert']);

    // Asset issue / return from the portal; keyed on asset_tag + employee_id.
    Route::post('/assets/issue', [\App\Http\Controllers\Api\AssetController::class, 'issue']);
    Route::post('/assets/return', [\App\Http\Controllers\Api\AssetController::class, 'return']);
});
