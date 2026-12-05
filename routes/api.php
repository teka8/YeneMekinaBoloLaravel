<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\YeneBoloEth1Controller;
use Illuminate\Support\Facades\Route;

// ── Public routes ──

Route::post('login', [AuthController::class, 'login']);
Route::post('user/register', [AuthController::class, 'register']);
Route::post('user/validateOtp', [AuthController::class, 'validateOtp']);
Route::get('user/{phone_number}/exists', [AuthController::class, 'forgotPassword']);
Route::put('user/{phone_number}/password', [AuthController::class, 'updatePassword']);

Route::post('yenebolowithcustomerid', [YeneBoloEth1Controller::class, 'store2']);
Route::post('sms', [YeneBoloEth1Controller::class, 'sendSms']);

// ── Authenticated routes ──

Route::middleware(['auth:sanctum', 'tenant.active'])->group(function () {

    // Current user info
    Route::get('me', [AuthController::class, 'me']);

    // ── Super Admin: Company & Branch management ──

    Route::middleware('can.do:company.manage')->prefix('companies')->group(function () {
        Route::get('/', [CompanyController::class, 'index']);
        Route::post('/', [CompanyController::class, 'store']);
        Route::get('{id}', [CompanyController::class, 'show']);
        Route::put('{id}', [CompanyController::class, 'update']);

        // Branches under a company (super_admin)
        Route::post('{companyId}/branches', [CompanyController::class, 'storeBranch']);
        Route::put('{companyId}/branches/{branchId}', [CompanyController::class, 'updateBranch']);
    });

    // Super admin reports & lists
    Route::middleware('can.do:company.manage')->group(function () {
        Route::get('admin_reports', [YeneBoloEth1Controller::class, 'adminReports']);
        Route::get('admin_daily_list', [YeneBoloEth1Controller::class, 'adminDailyList']);
        Route::get('admin_monthly_list', [YeneBoloEth1Controller::class, 'adminMonthlyList']);
        Route::get('admin_yearly_list', [YeneBoloEth1Controller::class, 'adminYearlyList']);
        Route::get('admin_total_list', [YeneBoloEth1Controller::class, 'adminTotalList']);

        Route::get('dailyadminsms', [YeneBoloEth1Controller::class, 'detail_dailysmsreport']);
        Route::get('monthlyadminsms', [YeneBoloEth1Controller::class, 'detail_monthlysmsreport']);
        Route::get('yearlyadminsms', [YeneBoloEth1Controller::class, 'detail_yearlysmsreport']);
        Route::get('totaladminsms', [YeneBoloEth1Controller::class, 'detail_totalsmsreport']);

        Route::get('alluser', [YeneBoloEth1Controller::class, 'alluser']);
    });

    // ── Center: User management (center_admin only) ──

    Route::middleware('can.do:users.manage')->prefix('users')->group(function () {
        Route::get('/', [UserManagementController::class, 'index']);
        Route::post('/', [UserManagementController::class, 'store']);
        Route::get('{id}', [UserManagementController::class, 'show']);
        Route::put('{id}', [UserManagementController::class, 'update']);
        Route::post('{id}/reset-password', [UserManagementController::class, 'resetPassword']);
    });

    // ── Center: Customers ──

    Route::middleware('can.do:customers.view')->group(function () {
        Route::get('yenebolo/daily-customers', [YeneBoloEth1Controller::class, 'getDailyCustomers']);
        Route::get('yenebolo/monthly-customers', [YeneBoloEth1Controller::class, 'getMonthlyCustomers']);
        Route::get('yenebolo/yearly-customers', [YeneBoloEth1Controller::class, 'getYearlyCustomers']);
        Route::get('yenebolo/all-customers', [YeneBoloEth1Controller::class, 'getAlltimeCustomers']);
        Route::get('yenebolo', [YeneBoloEth1Controller::class, 'getCustomerReport']);
    });

    Route::middleware('can.do:customers.create')->group(function () {
        Route::post('yenebolo', [YeneBoloEth1Controller::class, 'store']);
    });

    Route::middleware('can.do:customers.edit')->group(function () {
        Route::put('yenebolo/{id}', [YeneBoloEth1Controller::class, 'edit']);
    });

    Route::middleware('can.do:customers.delete')->group(function () {
        Route::delete('yenebolo/{id}', [YeneBoloEth1Controller::class, 'delete']);
    });

    // ── Center: SMS ──

    Route::middleware('can.do:sms.send')->group(function () {
        Route::post('yenebolo/sms-logs', [YeneBoloEth1Controller::class, 'createSmsLog']);
        Route::put('yenebolo/sms-logs/{id}', [YeneBoloEth1Controller::class, 'updateSmsLog']);
    });

    Route::middleware('can.do:sms.view_history')->group(function () {
        Route::get('yenebolo/sms-logs', [YeneBoloEth1Controller::class, 'getSmsLogs']);
        Route::get('yenebolo/sms-stats', [YeneBoloEth1Controller::class, 'getSmsStats']);
        Route::get('sms_report', [YeneBoloEth1Controller::class, 'smsReport']);
    });

    // ── Center: Calls / Contacts ──

    Route::middleware('can.do:calls.log')->group(function () {
        Route::post('yenebolo/contacts', [YeneBoloEth1Controller::class, 'logContact']);
    });

    Route::middleware('can.do:calls.view_history')->group(function () {
        Route::get('yenebolo/contacts', [YeneBoloEth1Controller::class, 'getContacts']);
    });

    // ── Center: Reports ──

    Route::middleware('can.do:reports.view')->group(function () {
        // Reports are served by the customer/sms endpoints above;
        // this group exists for future dedicated report endpoints.
    });

    // ── Center: Settings ──

    Route::middleware('can.do:settings.edit_messaging')->group(function () {
        Route::get('company-settings', [CompanySettingController::class, 'show']);
        Route::put('company-settings/branches/{branchId}/messaging', [CompanySettingController::class, 'updateBranch']);
    });

    Route::middleware('can.do:settings.edit_identity')->group(function () {
        Route::put('company-settings/branches/{branchId}/identity', [CompanySettingController::class, 'updateBranchIdentity']);
    });

    // ── Center: Audit logs ──

    Route::middleware('can.do:audit.view')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index']);
    });

    // ── User profile (all authenticated users) ──

    Route::get('user/profile', [CompanySettingController::class, 'profile']);
    Route::put('user/profile', [CompanySettingController::class, 'updateProfile']);
    Route::put('user/change-password', [CompanySettingController::class, 'changePassword']);
});
