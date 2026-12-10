<?php

use Illuminate\Support\Facades\Route;
use Webkul\Attendance\Http\Controllers\Employee\AttendanceController;

Route::group(['middleware' => ['web', 'admin_locale', 'user'], 'prefix' => 'attendance'], function () {
    Route::get('/', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
});
