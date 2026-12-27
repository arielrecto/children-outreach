<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Scanning\Http\Controllers\AttendanceController;
use App\Modules\Scanning\Http\Controllers\PointTransactionController;
use App\Modules\Scanning\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

// Undo rules are checked in ScanService.
Route::get('scan', [ScanController::class, 'index'])->name('scan');
Route::post('events/{event}/scan/attendance', [ScanController::class, 'attendance'])
    ->middleware('can:'.PermissionName::ScanAttendance->value)
    ->name('scan.attendance');
Route::post('events/{event}/scan/award', [ScanController::class, 'award'])
    ->middleware('can:'.PermissionName::AwardPoints->value)
    ->name('scan.award');
Route::delete('attendances/{attendance}', [AttendanceController::class, 'destroy'])->name('attendances.destroy');
Route::delete('point-transactions/{pointTransaction}', [PointTransactionController::class, 'destroy'])->name('point-transactions.destroy');
