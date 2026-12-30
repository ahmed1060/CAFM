<?php

use App\Http\Controllers\Dashboard\Assets\AssetCategoryController;
use App\Http\Controllers\Dashboard\Assets\AssetController;
use App\Http\Controllers\Dashboard\Assets\AssetMediaController;
use App\Http\Controllers\Dashboard\Buildings\BuildingController;
use App\Http\Controllers\Dashboard\Checklists\ChecklistController;
use App\Http\Controllers\Dashboard\ChecklistTaskGroups\ChecklistTaskGroupController;
use App\Http\Controllers\Dashboard\Companies\CompanyController;
use App\Http\Controllers\Dashboard\Companies\CompanyDefaultSlaController;
use App\Http\Controllers\Dashboard\Departments\DepartmentController;
use App\Http\Controllers\Dashboard\Exports\ExportBatchController;
use App\Http\Controllers\Dashboard\Floors\FloorController;
use App\Http\Controllers\Dashboard\Home\DashboardCardDetailsController;
use App\Http\Controllers\Dashboard\Home\HomeDashboardController;
use App\Http\Controllers\Dashboard\Imports\ImportBatchController;
use App\Http\Controllers\Dashboard\Incidents\IncidentController;
use App\Http\Controllers\Dashboard\Incidents\IncidentMediaController;
use App\Http\Controllers\Dashboard\Logs\SystemLogController;
use App\Http\Controllers\Dashboard\MaintenanceTasks\MaintenanceTaskController;
use App\Http\Controllers\Dashboard\Manager\ManagerHomeController;
use App\Http\Controllers\Dashboard\Notifications\NotificationController as DashboardNotificationController;
use App\Http\Controllers\Dashboard\OpenPpms\OpenPpmController;
use App\Http\Controllers\Dashboard\PpmPlans\PpmPlanController;
use App\Http\Controllers\Dashboard\ProductionLines\ProductionLineController;
use App\Http\Controllers\Dashboard\ReferenceData\CompanyIndustryController;
use App\Http\Controllers\Dashboard\ReferenceData\EnumCatalogController;
use App\Http\Controllers\Dashboard\ReferenceData\ServiceTypeController;
use App\Http\Controllers\Dashboard\Reports\AnalyticsController;
use App\Http\Controllers\Dashboard\Roles\RolePermissionController;
use App\Http\Controllers\Dashboard\Settings\SettingsController;
use App\Http\Controllers\Dashboard\Sites\SiteArchiveController;
use App\Http\Controllers\Dashboard\Sites\SiteAssetCategoryController;
use App\Http\Controllers\Dashboard\Sites\SiteController;
use App\Http\Controllers\Dashboard\Sites\SiteDepartmentController;
use App\Http\Controllers\Dashboard\Sites\SiteServiceSlaController;
use App\Http\Controllers\Dashboard\Supervisor\SupervisorHomeController;
use App\Http\Controllers\Dashboard\Units\UnitController;
use App\Http\Controllers\Dashboard\Users\UserController;
use App\Http\Controllers\Dashboard\WorkOrders\CorrectiveWorkOrderController;
use App\Http\Controllers\Dashboard\WorkOrders\WorkOrderController;
use App\Http\Controllers\Dashboard\WorkOrders\WorkOrderSparePartController;
use App\Http\Controllers\Dashboard\WorkPermits\WorkPermitController;
use App\Http\Controllers\Dashboard\WorkPermitTasks\WorkPermitTaskController;
use App\Http\Controllers\Dashboard\Zones\ZoneController;
use App\Http\Controllers\Mobile\Dashboard\MobileDashboardController;
use App\Http\Controllers\Mobile\Reports\MobileReportsController;
use App\Http\Controllers\Website\Auth\AuthController;
use App\Http\Controllers\Website\General\Media\MediaController;
use App\Http\Controllers\Website\General\Media\MediaFileController;
use Illuminate\Support\Facades\Route;

// SEC-15 (owner decision 15 Dec 2026): no self-registration. Accounts are created by admins,
// so the public sign-up and its site list are gone.
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('license');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/verify-reset-otp', [AuthController::class, 'verifyForgotPasswordOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});


// Private attachments (P1-13). Image tags can't send a token, so access rests on the
// signed, short-lived link, which is only issued inside responses the user may read.
// Not rate-limited: one page can show many images.
Route::get('media/file', [MediaFileController::class, 'show'])
    ->middleware('signed:relative')
    ->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':api')
    ->name('media.file');

// Routes that require auth but NOT a selected/authorized current site (e.g., set current site, upload temp media).
Route::middleware(['auth:sanctum', 'license'])->prefix('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/2fa/send', [AuthController::class, 'sendTwoFactorCode']);
    Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactorCode'])->middleware('platform.access');
});

Route::middleware(['auth:sanctum', 'license', '2fa.verified', 'platform.access'])->group(function () {

    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::get('/security-overview', [AuthController::class, 'securityOverview']);
        Route::delete('/sessions', [AuthController::class, 'revokeSession']);
        Route::post('/device-tokens', [AuthController::class, 'registerDeviceToken']);
        Route::delete('/device-tokens', [AuthController::class, 'removeDeviceToken']);
    });
    Route::patch('me', [AuthController::class, 'updateCurrentSite']);

    // Fixed lists for the web and the app (CLS-12). The same for every user and site.
    Route::get('meta/enums', [EnumCatalogController::class, 'index'])
        ->middleware('cache.headers:private;max_age=300;etag');

    // Media upload (temporary + chunked)
    Route::prefix('media')->group(function () {
        Route::post('/upload', [MediaController::class, 'upload']);
        Route::post('/upload-multiple', [MediaController::class, 'uploadMultiple']);
    });
});

// Main dashboard API routes require auth + current site access.
Route::middleware(['auth:sanctum', 'license', '2fa.verified', 'platform.access', 'current.site'])->group(function () {

    Route::get('reports/dashboard', HomeDashboardController::class);
    Route::get('reports/dashboard/cards/{card_key}/details', DashboardCardDetailsController::class);
    Route::get('reports/analytics', AnalyticsController::class);

    // Mobile dashboard stats (mobile-only)
    Route::get('mobile/dashboard/stats', [MobileDashboardController::class, 'stats']);

    // Mobile reports (mobile-only): catalog + all report payloads in one response
    Route::get('mobile/reports', [MobileReportsController::class, 'index']);

    Route::get('import-batches/{uuid}', [ImportBatchController::class, 'show']);
    Route::get('exports/{uuid}', [ExportBatchController::class, 'show']);
    Route::get('exports/{uuid}/download', [ExportBatchController::class, 'download']);

    // Companies routes
    Route::get('companies/stats', [CompanyController::class, 'stats']);
    Route::get('companies/export', [CompanyController::class, 'export']);
    // P1-29: company-wide default SLA per priority (used when a site has no SLA of its own).
    Route::get('companies/{company}/default-slas', [CompanyDefaultSlaController::class, 'index']);
    Route::put('companies/{company}/default-slas', [CompanyDefaultSlaController::class, 'update']);
    Route::apiResource('companies', CompanyController::class);

    // Settings routes (admin-only sections: client info, notifications, security)
    Route::prefix('settings')->group(function () {
        Route::put('client-info', [SettingsController::class, 'updateClientInfo']);
        Route::put('notification-settings', [SettingsController::class, 'updateNotificationSettings']);
        Route::put('security', [SettingsController::class, 'updateSecurity']);
    });

    // Sites routes
    Route::get('sites/template', [SiteController::class, 'downloadTemplate']);
    Route::post('sites/import', [SiteController::class, 'import']);
    Route::get('sites/export-full', [SiteController::class, 'exportFull']);
    Route::get('sites/export', [SiteController::class, 'export']);
    // P1-27: archive of deleted sites (super admin only). Registered before the resource so 'archived' is not read as a site id.
    Route::get('sites/archived', [SiteArchiveController::class, 'index']);
    Route::get('sites/archived/{id}', [SiteArchiveController::class, 'show']);
    Route::post('sites/archived/{id}/restore', [SiteArchiveController::class, 'restore']);
    Route::delete('sites/archived/{id}', [SiteArchiveController::class, 'destroy']);
    Route::apiResource('sites', SiteController::class);
    // V7 / CAFM Industrial (S2, decision M2): per-site "Require machine scan"
    Route::put('sites/{id}/industrial-settings', [\App\Http\Controllers\Dashboard\Sites\SiteIndustrialSettingsController::class, 'update']);
    // P1-31 (D1): the departments a site offers.
    Route::get('sites/{id}/departments', [SiteDepartmentController::class, 'index']);
    Route::put('sites/{id}/departments', [SiteDepartmentController::class, 'update']);
    Route::get('sites/{id}/asset-categories', [SiteAssetCategoryController::class, 'index']);
    Route::put('sites/{id}/asset-categories', [SiteAssetCategoryController::class, 'update']);
    Route::patch('sites/{id}/deactivate', [SiteController::class, 'deactivate']);
    Route::post('sites/{id}/assign-manager', [SiteController::class, 'assignManager']);
    Route::apiResource('site-service-slas', SiteServiceSlaController::class);

    // Zones routes
    Route::apiResource('zones', ZoneController::class);

    // Buildings routes
    Route::get('buildings/template', [BuildingController::class, 'downloadTemplate']);
    Route::post('buildings/import', [BuildingController::class, 'import']);
    Route::apiResource('buildings', BuildingController::class);
    Route::get('buildings/{building}/floors', [BuildingController::class, 'floors']);
    Route::get('buildings/{building}/units', [BuildingController::class, 'units']);
    Route::get('floors/template', [FloorController::class, 'downloadTemplate']);
    Route::post('floors/import', [FloorController::class, 'import']);
    Route::get('floors/{floor}/units', [FloorController::class, 'units']);
    Route::apiResource('floors', FloorController::class);
    Route::get('units/template', [UnitController::class, 'downloadTemplate']);
    Route::post('units/import', [UnitController::class, 'import']);
    Route::apiResource('units', UnitController::class);

    // Departments routes
    Route::get('departments/options', [DepartmentController::class, 'options']);
    Route::apiResource('departments', DepartmentController::class);
    // P1-31 (D1): a department's categories.
    Route::get('departments/{id}/categories', [DepartmentController::class, 'categories']);
    Route::post('departments/{id}/categories', [DepartmentController::class, 'storeCategory']);
    Route::put('departments/{id}/categories/{categoryId}', [DepartmentController::class, 'updateCategory']);
    Route::delete('departments/{id}/categories/{categoryId}', [DepartmentController::class, 'destroyCategory']);

    // Users routes
    Route::get('users/stats', [UserController::class, 'stats']);
    Route::get('users/technicians', [UserController::class, 'technicians']);
    Route::post('users/bulk-activate', [UserController::class, 'bulkActivate']);
    Route::apiResource('users', UserController::class);
    Route::post('users/{id}/assign-sites', [UserController::class, 'assignSites']);
    Route::post('users/{id}/assign-departments', [UserController::class, 'assignDepartments']);
    Route::delete('users/{userId}/sites/{siteId}', [UserController::class, 'removeSite']);
    Route::patch('users/{user}/status', [UserController::class, 'updateStatus']);
    Route::post('users/{user}/unlock-sign-in', [UserController::class, 'unlockSignIn']);

    // Role ↔ permission catalogue (super admin via Gate::before; others need explicit grants)
    Route::get('roles', [RolePermissionController::class, 'roles']);
    Route::get('permissions', [RolePermissionController::class, 'index']);
    Route::get('roles/{role_id}/permissions', [RolePermissionController::class, 'permissionsForRole']);
    Route::put('roles/{role_id}/permissions', [RolePermissionController::class, 'sync']);

    // Supervisor dashboard
    Route::get('supervisor/profile', [SupervisorHomeController::class, 'profile']);
    Route::get('supervisor/dashboard', [SupervisorHomeController::class, 'dashboard']);
    Route::get('supervisor/home', [SupervisorHomeController::class, 'home']);
    Route::get('supervisor/tasks', [SupervisorHomeController::class, 'tasks']);
    Route::get('supervisor/members', [SupervisorHomeController::class, 'members']);
    Route::get('supervisor/task-details/{id}', [SupervisorHomeController::class, 'taskDetails']);
    Route::get('supervisor/analytics', [SupervisorHomeController::class, 'analytics']);

    // Manager dashboard
    Route::get('manager/home', [ManagerHomeController::class, 'home']);
    Route::get('manager/analytics', [ManagerHomeController::class, 'analytics']);

    // Dashboard notifications routes
    Route::get('notifications', [DashboardNotificationController::class, 'index']);
    Route::get('notifications/unread-count', [DashboardNotificationController::class, 'unreadNotificationsCount']);
    Route::get('notifications/{notification}', [DashboardNotificationController::class, 'show']);
    Route::put('notifications/mark', [DashboardNotificationController::class, 'markMyNotificationsAsRead']);
    // Marks one notification read, on purpose (FE-11). GET /notifications/{id} still marks it read
    // too, for the mobile builds already installed that still open it with a GET.
    Route::patch('notifications/{notification}/read', [DashboardNotificationController::class, 'markAsRead']);

    Route::get('system-logs', [SystemLogController::class, 'index']);
    Route::get('system-logs/{system_log}', [SystemLogController::class, 'show']);

    // Asset categories (global configuration)
    Route::apiResource('asset-categories', AssetCategoryController::class);

    // Reference data (service types & maintenance categories for dropdowns)
    Route::get('service-types', [ServiceTypeController::class, 'index']); // Includes maintenance_categories for MAINTENANCE type
    Route::get('company-industries', [CompanyIndustryController::class, 'index']);

    // PPM plans routes
    Route::get('ppm-plans/stats', [PpmPlanController::class, 'stats']);
    Route::get('ppm-plans/export', [PpmPlanController::class, 'export']);
    Route::get('ppm-plans/template', [PpmPlanController::class, 'downloadTemplate']);
    Route::post('ppm-plans/import', [PpmPlanController::class, 'import']);
    Route::post('ppm-plans/{id}/renew', [PpmPlanController::class, 'renew']);
    Route::apiResource('ppm-plans', PpmPlanController::class);
    Route::get('ppm-plans/{id}/technicians', [PpmPlanController::class, 'getTechnicians']);

    // Open PPMs (from work_orders with ppm_plan_id): list, stats, show detail only
    Route::get('open-ppms/stats', [OpenPpmController::class, 'stats']);
    Route::get('open-ppms/export', [OpenPpmController::class, 'export']);
    Route::post('open-ppms/bulk', [OpenPpmController::class, 'bulk']);
    Route::get('open-ppms/technicians', [OpenPpmController::class, 'technicians']);
    Route::get('open-ppms', [OpenPpmController::class, 'index']);
    Route::get('open-ppms/{id}/technicians', [OpenPpmController::class, 'techniciansForWorkOrder']);
    Route::post('open-ppms/{id}/complete', [OpenPpmController::class, 'complete']);
    Route::post('open-ppms/{id}/set-on-hold', [OpenPpmController::class, 'setOnHold']);
    Route::post('open-ppms/{id}/set-on-progress', [OpenPpmController::class, 'setOnProgress']);
    Route::post('open-ppms/{id}/hold/decide', [OpenPpmController::class, 'decideHold']);
    Route::post('open-ppms/{id}/hold/extend', [OpenPpmController::class, 'extendHold']);
    Route::post('open-ppms/{id}/hold/extension/decide', [OpenPpmController::class, 'decideHoldExtension']);
    Route::get('open-ppms/{id}', [OpenPpmController::class, 'show']);


    // Incidents routes
    Route::get('incidents/contributing-factors', [IncidentController::class, 'contributingFactors']);
    Route::get('incidents/export', [IncidentController::class, 'export']);
    Route::get('incidents/stats', [IncidentController::class, 'stats']);
    Route::get('incidents/template', [IncidentController::class, 'downloadTemplate']);
    Route::post('incidents/import', [IncidentController::class, 'import']);
    // Mobile create incident (minimal payload)
    Route::post('mobile/incidents', [IncidentController::class, 'storeMobile']);
    Route::apiResource('incidents', IncidentController::class);
    Route::post('incidents/{incident}/media', [IncidentMediaController::class, 'storeForIncident']);

    // Checklists routes
    Route::get('checklists/stats', [ChecklistController::class, 'stats']);
    Route::get('checklists/filter-assets', [ChecklistController::class, 'filterAssets']);
    Route::get('checklists/export', [ChecklistController::class, 'export']);
    Route::get('checklists/template', [ChecklistController::class, 'downloadTemplate']);
    Route::post('checklists/import', [ChecklistController::class, 'import']);
    Route::apiResource('checklists', ChecklistController::class)->except(['update']);
    Route::put('checklists/{checklist}', [ChecklistController::class, 'update'])->name('checklists.update');

    // Checklist task groups (per-checklist; filter with ?checklist_id= for select)
    Route::apiResource('checklist-task-groups', ChecklistTaskGroupController::class);

    // Maintenance tasks routes
    Route::get('maintenance-tasks/template', [MaintenanceTaskController::class, 'downloadTemplate']);
    Route::post('maintenance-tasks/import', [MaintenanceTaskController::class, 'import']);
    Route::apiResource('maintenance-tasks', MaintenanceTaskController::class);

    // Work permits routes
    Route::get('work-permits/stats', [WorkPermitController::class, 'stats']);
    Route::get('work-permits/export', [WorkPermitController::class, 'export']);
    Route::get('work-permits/template', [WorkPermitController::class, 'downloadTemplate']);
    Route::post('work-permits/import', [WorkPermitController::class, 'import']);
    Route::apiResource('work-permits', WorkPermitController::class);
    Route::post('work-permits/{id}/attach-assets', [WorkPermitController::class, 'attachAssets']);
    Route::post('work-permits/{id}/sync-assets', [WorkPermitController::class, 'syncAssets']);
    Route::delete('work-permits/{id}/assets/{assetId}', [WorkPermitController::class, 'detachAssets']);

    // Work permit tasks routes
    Route::get('work-permit-tasks/template', [WorkPermitTaskController::class, 'downloadTemplate']);
    Route::post('work-permit-tasks/import', [WorkPermitTaskController::class, 'import']);
    Route::apiResource('work-permit-tasks', WorkPermitTaskController::class);

    // Corrective work orders routes
    //client
    Route::get('corrective-work-orders/stats', [CorrectiveWorkOrderController::class, 'stats']);
    Route::get('corrective-work-orders/technicians', [CorrectiveWorkOrderController::class, 'technicians']);
    Route::get('corrective-work-orders/{id}/technicians', [CorrectiveWorkOrderController::class, 'techniciansForWorkOrder']);
    Route::apiResource('corrective-work-orders', CorrectiveWorkOrderController::class);

    Route::post('work-orders/{id}/set-on-hold', [CorrectiveWorkOrderController::class, 'setOnHold']);
    Route::post('work-orders/{id}/set-on-progress', [CorrectiveWorkOrderController::class, 'setOnProgress']);

    //technian
    Route::post('corrective-work-orders/{id}/assign', [CorrectiveWorkOrderController::class, 'assign']);
    // Route::post('corrective-work-orders/{id}/responding', [CorrectiveWorkOrderController::class, 'responding']);
    Route::post('corrective-work-orders/{id}/start', [CorrectiveWorkOrderController::class, 'start']);
    Route::post('corrective-work-orders/{id}/complete', [CorrectiveWorkOrderController::class, 'complete']);
    Route::post('corrective-work-orders/{id}/set-on-hold', [CorrectiveWorkOrderController::class, 'setOnHold']);
    Route::post('corrective-work-orders/{id}/set-on-progress', [CorrectiveWorkOrderController::class, 'setOnProgress']);
    Route::post('corrective-work-orders/{id}/reassign-same', [CorrectiveWorkOrderController::class, 'reassignSameTechnician']);
    Route::post('corrective-work-orders/{id}/close', [CorrectiveWorkOrderController::class, 'close']);
    // V7 / CAFM Industrial (S2): staff correct the machine on a request until it is closed
    Route::put('corrective-work-orders/{id}/machine', [\App\Http\Controllers\Dashboard\WorkOrders\RequestMachineController::class, 'update']);
    Route::post('corrective-work-orders/{id}/spare-parts-requests', [CorrectiveWorkOrderController::class, 'createSparePartsRequest']);
    Route::get('corrective-work-orders/{id}/spare-parts-requests', [CorrectiveWorkOrderController::class, 'getSparePartsRequests']);

    // PPM work orders maintenance tasks routes
    Route::get('work-orders/my-assigned/stats', [WorkOrderController::class, 'myAssignedStats']);
    Route::get('work-orders/my-assigned/performance', [WorkOrderController::class, 'myAssignedPerformance']);
    Route::get('work-orders/my-assigned', [WorkOrderController::class, 'myAssigned']);
    Route::get('work-orders/{id}/tasks', [WorkOrderController::class, 'getTasks']);
    Route::post('work-orders/{id}/tasks/complete', [WorkOrderController::class, 'completeTasks']);
    Route::put('work-orders/{id}/tasks/{taskId}', [WorkOrderController::class, 'updateTask']);
    Route::delete('work-orders/{id}/tasks/{taskId}', [WorkOrderController::class, 'uncompleteTask']);
    Route::post('work-orders/{id}/assign', [WorkOrderController::class, 'assign']);

    // Spare parts used (linked to work order + asset from work order)
    Route::get('work-orders/{work_order}/spare-parts', [WorkOrderSparePartController::class, 'index']);
    Route::post('work-orders/{work_order}/spare-parts', [WorkOrderSparePartController::class, 'store']);
    Route::patch('spare-parts/{work_order_spare_part}', [WorkOrderSparePartController::class, 'update']);
    Route::delete('spare-parts/{work_order_spare_part}', [WorkOrderSparePartController::class, 'destroy']);
    // V7 / CAFM Industrial (S4): running-hours counters of machines
    Route::get('assets/{id}/meter-readings', [\App\Http\Controllers\Dashboard\Assets\MeterReadingController::class, 'index']);
    Route::post('assets/{id}/meter-readings', [\App\Http\Controllers\Dashboard\Assets\MeterReadingController::class, 'store']);
    Route::post('meter-readings/round', [\App\Http\Controllers\Dashboard\Assets\MeterReadingController::class, 'round']);
    // V7 / CAFM Industrial (S3): one spare-parts model for correctives and PPMs
    Route::get('work-orders/{id}/parts', [\App\Http\Controllers\Dashboard\WorkOrders\WorkOrderPartController::class, 'index']);
    Route::post('work-orders/{id}/parts', [\App\Http\Controllers\Dashboard\WorkOrders\WorkOrderPartController::class, 'store']);
    foreach (['approve', 'reject', 'issue', 'use', 'cancel'] as $partAction) {
        Route::post("work-order-parts/{id}/{$partAction}", [\App\Http\Controllers\Dashboard\WorkOrders\WorkOrderPartController::class, $partAction]);
    }
    Route::post('work-order-parts/{id}/return', [\App\Http\Controllers\Dashboard\WorkOrders\WorkOrderPartController::class, 'giveBack']);
    // V7 parts catalog (owner, Dec 23): Industrial machines' parts lists, the company catalog, stock and suppliers
    Route::get('work-orders/{id}/part-options', [\App\Http\Controllers\Dashboard\WorkOrders\WorkOrderPartController::class, 'options']);
    Route::get('assets/{id}/spare-parts', [\App\Http\Controllers\Dashboard\SpareParts\MachineSparePartController::class, 'index']);
    Route::post('assets/{id}/spare-parts', [\App\Http\Controllers\Dashboard\SpareParts\MachineSparePartController::class, 'store']);
    Route::patch('asset-spare-parts/{id}', [\App\Http\Controllers\Dashboard\SpareParts\MachineSparePartController::class, 'update']);
    Route::delete('asset-spare-parts/{id}', [\App\Http\Controllers\Dashboard\SpareParts\MachineSparePartController::class, 'destroy']);
    Route::get('parts-catalog', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'index']);
    Route::get('parts-catalog/template', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'downloadTemplate']);
    Route::post('parts-catalog/import', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'import']);
    Route::post('parts-catalog/import/sheets', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'sheets']);
    Route::put('parts-catalog/{id}/stock', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'stock']);
    Route::post('parts-catalog/{id}/receive', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'receive']);
    Route::get('parts-catalog/{id}/movements', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'movements']);
    // Warehouse, part 2 (step 5.1): the page's sites, and what waits to be issued or returned
    Route::get('warehouse/sites', [\App\Http\Controllers\Dashboard\SpareParts\WarehouseController::class, 'sites']);
    Route::get('warehouse/requests', [\App\Http\Controllers\Dashboard\SpareParts\WarehouseController::class, 'requests']);
    Route::get('warehouse/reorder/export', [\App\Http\Controllers\Dashboard\SpareParts\WarehouseController::class, 'exportReorder']);
    Route::post('parts-catalog/{id}/suppliers', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'saveSupplier']);
    Route::delete('parts-catalog/{id}/suppliers/{supplierId}', [\App\Http\Controllers\Dashboard\SpareParts\SparePartCatalogController::class, 'removeSupplier']);

    // Assets routes (static paths before {asset} so "stats"/"export"/… are never bound as IDs)
    // V7 / CAFM Industrial (S2): the machine on a request, for every role that can create or edit one
    Route::get('assets/options', [\App\Http\Controllers\Dashboard\Assets\AssetOptionsController::class, 'options']);
    Route::get('assets/lookup', [\App\Http\Controllers\Dashboard\Assets\AssetOptionsController::class, 'lookup']);
    Route::get('assets/stats', [AssetController::class, 'stats']);
    Route::post('assets/scan-qr', [AssetController::class, 'scanQr']);
    Route::get('assets/template', [AssetController::class, 'downloadTemplate']);
    Route::post('assets/import', [AssetController::class, 'import']);
    Route::get('assets/export', [AssetController::class, 'export']);
    Route::get('assets/{asset}/ppm-plans', [AssetController::class, 'relatedPpmPlans']);
    Route::get('assets/{asset}/qr-code', [AssetController::class, 'downloadQrCode']);
    Route::apiResource('assets', AssetController::class);
    Route::apiResource('asset-media', AssetMediaController::class);
    Route::post('asset-media/bulk', [AssetMediaController::class, 'storeBulk']);
    Route::post('assets/{asset}/media', [AssetMediaController::class, 'storeForAsset']);

    // V7 / CAFM Industrial (S1): production lines of a site
    Route::apiResource('production-lines', ProductionLineController::class);
    // V7 / CAFM Industrial (S5): a line at a glance (dashboard and readings round)
    Route::get('production-lines/{id}/status', [\App\Http\Controllers\Dashboard\ProductionLines\LineStatusController::class, 'show']);
});
