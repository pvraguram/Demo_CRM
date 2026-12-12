<?php

use Illuminate\Support\Facades\Route;
use Webkul\Attendance\Http\Controllers\Admin\AttendanceApprovalController;
use Webkul\Attendance\Http\Controllers\Admin\AttendanceReportController;
use Webkul\Attendance\Http\Controllers\Admin\AttendanceSettingController;
use Webkul\Attendance\Http\Controllers\Admin\CompanyHolidayController;

Route::group(['middleware' => ['web', 'admin_locale', 'user'], 'prefix' => trim(env('APP_ADMIN_PATH', 'admin'), '/').'/attendance'], function () {
    Route::get('approvals', [AttendanceApprovalController::class, 'index'])->name('admin.attendance.approvals.index');
    Route::post('approvals/{id}/approve', [AttendanceApprovalController::class, 'approve'])->name('admin.attendance.approvals.approve');
    Route::post('approvals/{id}/reject', [AttendanceApprovalController::class, 'reject'])->name('admin.attendance.approvals.reject');
    Route::post('approvals/{id}/override', [AttendanceApprovalController::class, 'override'])->name('admin.attendance.approvals.override');

    Route::get('holidays', [CompanyHolidayController::class, 'index'])->name('admin.attendance.holidays.index');
    Route::get('holidays/{id}/edit', [CompanyHolidayController::class, 'edit'])->name('admin.attendance.holidays.edit');
    Route::post('holidays', [CompanyHolidayController::class, 'store'])->name('admin.attendance.holidays.store');
    Route::put('holidays/{id}', [CompanyHolidayController::class, 'update'])->name('admin.attendance.holidays.update');
    Route::delete('holidays/{id}', [CompanyHolidayController::class, 'destroy'])->name('admin.attendance.holidays.destroy');

    Route::get('settings', [AttendanceSettingController::class, 'edit'])->name('admin.attendance.settings.edit');
    Route::put('settings', [AttendanceSettingController::class, 'update'])->name('admin.attendance.settings.update');

    Route::get('reports', [AttendanceReportController::class, 'index'])->name('admin.attendance.reports.index');
    Route::get('reports/export', [AttendanceReportController::class, 'export'])->name('admin.attendance.reports.export');
});
