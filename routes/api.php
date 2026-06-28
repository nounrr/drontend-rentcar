<?php

use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\AppSettingController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\DocumentTemplateController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserAccessController;
use App\Http\Controllers\Api\UserAuthController;
use App\Http\Controllers\Api\OilChangeController;
use App\Http\Controllers\Api\MaintenanceRecordController;
use App\Http\Controllers\Api\VehicleCategoryController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')->group(function (): void {
    Route::post('/register', [UserAuthController::class, 'register']);
    Route::post('/login', [UserAuthController::class, 'login']);
    Route::post('/forgot-password', [UserAuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [UserAuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [UserAuthController::class, 'me']);
        Route::put('/profile', [UserAuthController::class, 'updateProfile']);
        Route::put('/password', [UserAuthController::class, 'updatePassword']);
        Route::post('/logout', [UserAuthController::class, 'logout']);
    });
});

Route::prefix('customers')->group(function (): void {
    Route::post('/register', [CustomerAuthController::class, 'register']);
    Route::post('/login', [CustomerAuthController::class, 'login']);
    Route::post('/forgot-password', [CustomerAuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [CustomerAuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [CustomerAuthController::class, 'me']);
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
    });
});

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'auth.user'])
    ->group(function (): void {
        Route::get('/permissions', [PermissionController::class, 'index']);
        Route::get('/settings', [AppSettingController::class, 'show']);
        Route::put('/settings', [AppSettingController::class, 'update']);
        Route::post('/permissions', [PermissionController::class, 'store']);
        Route::get('/permissions/{permission}', [PermissionController::class, 'show']);
        Route::put('/permissions/{permission}', [PermissionController::class, 'update']);
        Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy']);

        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::get('/roles/{role}', [RoleController::class, 'show']);
        Route::put('/roles/{role}', [RoleController::class, 'update']);
        Route::delete('/roles/{role}', [RoleController::class, 'destroy']);
        Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions']);

        Route::get('/users', [UserAccessController::class, 'index']);
        Route::post('/users', [UserAccessController::class, 'store']);
        Route::delete('/users/bulk-delete', [UserAccessController::class, 'bulkDelete']);
        Route::get('/users/{user}', [UserAccessController::class, 'show']);
        Route::put('/users/{user}', [UserAccessController::class, 'update']);
        Route::delete('/users/{user}', [UserAccessController::class, 'destroy']);
        Route::put('/users/{user}/roles', [UserAccessController::class, 'syncRoles']);
        Route::put('/users/{user}/permissions', [UserAccessController::class, 'syncPermissions']);

        Route::get('/customers', [CustomerController::class, 'index']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::delete('/customers/bulk-delete', [CustomerController::class, 'bulkDelete']);
        Route::put('/customers/bulk-status', [CustomerController::class, 'bulkUpdateStatus']);
        Route::get('/customers/{customer}', [CustomerController::class, 'show']);
        Route::put('/customers/{customer}', [CustomerController::class, 'update']);
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);

        Route::get('/brands', [BrandController::class, 'index']);
        Route::post('/brands', [BrandController::class, 'store']);
        Route::delete('/brands/bulk-delete', [BrandController::class, 'bulkDelete']);
        Route::get('/brands/{brand}', [BrandController::class, 'show']);
        Route::put('/brands/{brand}', [BrandController::class, 'update']);
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy']);

        Route::get('/vehicle-categories', [VehicleCategoryController::class, 'index']);
        Route::post('/vehicle-categories', [VehicleCategoryController::class, 'store']);
        Route::delete('/vehicle-categories/bulk-delete', [VehicleCategoryController::class, 'bulkDelete']);
        Route::get('/vehicle-categories/{vehicleCategory}', [VehicleCategoryController::class, 'show']);
        Route::put('/vehicle-categories/{vehicleCategory}', [VehicleCategoryController::class, 'update']);
        Route::delete('/vehicle-categories/{vehicleCategory}', [VehicleCategoryController::class, 'destroy']);

        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::post('/vehicles', [VehicleController::class, 'store']);
        Route::delete('/vehicles/bulk-delete', [VehicleController::class, 'bulkDelete']);
        Route::put('/vehicles/bulk-status', [VehicleController::class, 'bulkUpdateStatus']);
        Route::get('/vehicles/{vehicle}/mileage-history', [VehicleController::class, 'mileageHistory']);
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update']);
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);

        Route::get('/reservations', [ReservationController::class, 'index']);
        Route::post('/reservations', [ReservationController::class, 'store']);
        Route::delete('/reservations/bulk-delete', [ReservationController::class, 'bulkDelete']);
        Route::get('/reservations/{reservation}', [ReservationController::class, 'show']);
        Route::put('/reservations/{reservation}', [ReservationController::class, 'update']);
        Route::delete('/reservations/{reservation}', [ReservationController::class, 'destroy']);
        Route::patch('/reservations/{reservation}/status', [ReservationController::class, 'updateStatus']);
        Route::post('/reservations/{reservation}/complete', [ReservationController::class, 'complete']);

        // Oil changes / maintenance
        Route::get('/maintenance/overview', [OilChangeController::class, 'overview']);
        Route::get('/maintenance-records', [MaintenanceRecordController::class, 'index']);
        Route::post('/maintenance-records', [MaintenanceRecordController::class, 'store']);
        Route::delete('/maintenance-records/{maintenanceRecord}', [MaintenanceRecordController::class, 'destroy']);
        Route::get('/oil-changes', [OilChangeController::class, 'index']);
        Route::post('/oil-changes', [OilChangeController::class, 'store']);
        Route::delete('/oil-changes/{oilChange}', [OilChangeController::class, 'destroy']);

        Route::get('/payments', [PaymentController::class, 'all']);
        Route::get('/reservations/{reservation}/payments', [PaymentController::class, 'index']);
        Route::post('/reservations/{reservation}/payments', [PaymentController::class, 'store']);
        Route::put('/reservations/{reservation}/payments/{payment}', [PaymentController::class, 'update']);
        Route::delete('/reservations/{reservation}/payments/{payment}', [PaymentController::class, 'destroy']);

        // Document templates
        Route::get('/document-templates', [DocumentTemplateController::class, 'index']);
        Route::post('/document-templates', [DocumentTemplateController::class, 'store']);
        Route::get('/document-templates/{documentTemplate}', [DocumentTemplateController::class, 'show']);
        Route::put('/document-templates/{documentTemplate}', [DocumentTemplateController::class, 'update']);
        Route::delete('/document-templates/{documentTemplate}', [DocumentTemplateController::class, 'destroy']);
        Route::post('/document-templates/{documentTemplate}/generate', [DocumentTemplateController::class, 'generate']);
        Route::get('/document-templates/{documentTemplate}/preview', [DocumentTemplateController::class, 'preview']);

        // Generated documents
        Route::get('/generated-documents', [DocumentTemplateController::class, 'documents']);
        Route::get('/generated-documents/{generatedDocument}/download', [DocumentTemplateController::class, 'downloadDocument']);
        Route::delete('/generated-documents/{generatedDocument}', [DocumentTemplateController::class, 'destroyDocument']);
    });
