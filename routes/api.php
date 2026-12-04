<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\YeneBoloEth1Controller;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('login', [AuthController::class, 'login']);
Route::post('user/register', [AuthController::class, 'register']);
Route::post('user/validateOtp', [AuthController::class, 'validateOtp']);
Route::get('user/{phone_number}/exists', [AuthController::class, 'forgotPassword']);
Route::put('user/{phone_number}/password', [AuthController::class, 'updatePassword']);

Route::post('yenebolowithcustomerid', [YeneBoloEth1Controller::class, 'store2']);
Route::post('sms', [YeneBoloEth1Controller::class, 'sendSms']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    // YeneBolo customer management
    Route::post('yenebolo', [YeneBoloEth1Controller::class, 'store']);
    Route::put('yenebolo/{id}', [YeneBoloEth1Controller::class, 'edit']);
    Route::delete('yenebolo/{id}', [YeneBoloEth1Controller::class, 'delete']);

    // Customer contact tracking
    Route::post('yenebolo/contacts', [YeneBoloEth1Controller::class, 'logContact']);
    Route::get('yenebolo/contacts', [YeneBoloEth1Controller::class, 'getContacts']);

    // SMS logs
    Route::post('yenebolo/sms-logs', [YeneBoloEth1Controller::class, 'createSmsLog']);
    Route::put('yenebolo/sms-logs/{id}', [YeneBoloEth1Controller::class, 'updateSmsLog']);
    Route::get('yenebolo/sms-logs', [YeneBoloEth1Controller::class, 'getSmsLogs']);
    Route::get('yenebolo/sms-stats', [YeneBoloEth1Controller::class, 'getSmsStats']);

    // Customer list endpoints
    Route::get('yenebolo/daily-customers', [YeneBoloEth1Controller::class, 'getDailyCustomers']);
    Route::get('yenebolo/monthly-customers', [YeneBoloEth1Controller::class, 'getMonthlyCustomers']);
    Route::get('yenebolo/yearly-customers', [YeneBoloEth1Controller::class, 'getYearlyCustomers']);
    Route::get('yenebolo/all-customers', [YeneBoloEth1Controller::class, 'getAlltimeCustomers']);
    Route::get('yenebolo', [YeneBoloEth1Controller::class, 'getCustomerReport']);

    // Reports
    Route::get('sms_report', [YeneBoloEth1Controller::class, 'smsReport']);

    // Admin routes
    Route::get('admin_reports', [YeneBoloEth1Controller::class, 'adminReports']);
    Route::get('admin_daily_list', [YeneBoloEth1Controller::class, 'adminDailyList']);
    Route::get('admin_monthly_list', [YeneBoloEth1Controller::class, 'adminMonthlyList']);
    Route::get('admin_yearly_list', [YeneBoloEth1Controller::class, 'adminYearlyList']);
    Route::get('admin_total_list', [YeneBoloEth1Controller::class, 'adminTotalList']);

    // Admin SMS reports
    Route::get('dailyadminsms', [YeneBoloEth1Controller::class, 'detail_dailysmsreport']);
    Route::get('monthlyadminsms', [YeneBoloEth1Controller::class, 'detail_monthlysmsreport']);
    Route::get('yearlyadminsms', [YeneBoloEth1Controller::class, 'detail_yearlysmsreport']);
    Route::get('totaladminsms', [YeneBoloEth1Controller::class, 'detail_totalsmsreport']);

    // Admin users
    Route::get('alluser', [YeneBoloEth1Controller::class, 'alluser']);

    // Company settings
    Route::get('company-settings', [CompanySettingController::class, 'show']);
    Route::put('company-settings', [CompanySettingController::class, 'update']);

    // User profile
    Route::get('user/profile', [CompanySettingController::class, 'profile']);
    Route::put('user/profile', [CompanySettingController::class, 'updateProfile']);
    Route::put('user/change-password', [CompanySettingController::class, 'changePassword']);
});
