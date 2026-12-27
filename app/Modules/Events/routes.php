<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Events\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::resource('events', EventController::class)->except(['index', 'show'])
    ->middleware('can:'.PermissionName::ManageEvents->value);
Route::resource('events', EventController::class)->only(['index', 'show'])
    ->middleware('can:'.PermissionName::ViewEvents->value);
