<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Students\Http\Controllers\StudentController;
use App\Modules\Students\Http\Controllers\StudentIdCardController;
use App\Modules\Students\Http\Controllers\StudentImportController;
use App\Modules\Students\Http\Controllers\StudentPhotoController;
use Illuminate\Support\Facades\Route;

// The fixed paths come before students/{student}.
Route::middleware('can:'.PermissionName::AddStudents->value)->group(function () {
    Route::resource('students', StudentController::class)->only(['create', 'store']);
    Route::get('students/import', [StudentImportController::class, 'create'])->name('students.import.create');
    Route::get('students/import/template', [StudentImportController::class, 'template'])->name('students.import.template');
    Route::post('students/import/check', [StudentImportController::class, 'check'])->name('students.import.check');
    Route::post('students/import', [StudentImportController::class, 'store'])->name('students.import.store');
});
Route::middleware('can:'.PermissionName::ManageStudents->value)->group(function () {
    Route::resource('students', StudentController::class)->only(['edit', 'update', 'destroy']);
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
