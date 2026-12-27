<?php

use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Http\Controllers\BoothController;
use App\Modules\Booths\Http\Controllers\BoothItemController;
use App\Modules\Booths\Http\Controllers\BoothScanController;
use Illuminate\Support\Facades\Route;

// Setting up booths.
Route::resource('events.booths', BoothController::class)
    ->shallow()
    ->only(['create', 'store', 'edit', 'update', 'destroy'])
    ->middleware('can:'.PermissionName::ManageEvents->value);

// Running them. Who may run which booth is checked in the controllers.
Route::get('booths', [BoothController::class, 'index'])->name('booths.index');
Route::get('booths/{booth}', [BoothController::class, 'show'])->name('booths.show');
Route::post('booths/{booth}/items', [BoothItemController::class, 'store'])->name('booths.items.store');
Route::delete('booths/{booth}/items/{item}', [BoothItemController::class, 'destroy'])
    ->scopeBindings()
    ->name('booths.items.destroy');
Route::post('booths/{booth}/scan', [BoothScanController::class, 'store'])->name('booths.scan');
Route::post('booths/{booth}/balance', [BoothScanController::class, 'balance'])
    ->middleware('throttle:60,1')
    ->name('booths.balance');
