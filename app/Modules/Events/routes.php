<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Events\Http\Controllers\EventCalendarController;
use App\Modules\Events\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

// Before the resource, or "calendar" would be read as an event id.
Route::get('events/calendar', EventCalendarController::class)->name('events.calendar')
    ->middleware('can:'.PermissionName::ViewEvents->value);

// Which events a planner may change is checked by Event::canBeChangedBy.
Route::resource('events', EventController::class)->except(['index', 'show'])
    ->middleware('can:'.PermissionName::PlanEvents->value);
Route::resource('events', EventController::class)->only(['index', 'show'])
    ->middleware('can:'.PermissionName::ViewEvents->value);
