<?php

use Illuminate\Support\Facades\Route;

// Each feature registers its own routes: see app/Modules/*/routes.php.
Route::redirect('/', '/dashboard')->name('home');

require __DIR__.'/settings.php';
