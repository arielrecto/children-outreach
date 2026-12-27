<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Students\Http\Controllers\StudentController;
use App\Modules\Students\Http\Controllers\StudentIdCardController;
use App\Modules\Students\Http\Controllers\StudentPhotoController;
use Illuminate\Support\Facades\Route;

// The fixed paths come before students/{student}.
Route::middleware('can:'.PermissionName::ManageStudents->value)->group(function () {
    Route::resource('students', StudentController::class)->except(['index', 'show']);
    Route::post('students/{student}/qr-code', [StudentController::class, 'replaceQrCode'])->name('students.qr-code');
});
Route::get('students/id-cards', StudentIdCardController::class)
    ->middleware('can:'.PermissionName::PrintStudentIds->value)
    ->name('students.id-cards');
Route::middleware('can:'.PermissionName::ViewStudents->value)->group(function () {
    Route::resource('students', StudentController::class)->only(['index', 'show']);
});

// Anyone who may see profiles or print IDs; checked in the controller.
Route::get('students/{student}/photo', StudentPhotoController::class)->name('students.photo');
