<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Access\Http\Controllers\RoleController;
use App\Modules\Access\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::resource('users', UserController::class)->except('show')
    ->middleware('can:'.PermissionName::ManageUsers->value);
Route::resource('roles', RoleController::class)->except('show')
    ->middleware('can:'.PermissionName::ManageRoles->value);
