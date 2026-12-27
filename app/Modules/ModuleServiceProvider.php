<?php

namespace App\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base for every module. A module is a folder in app/Modules with a provider
 * that extends this class and is listed in bootstrap/providers.php. Its
 * routes.php and Database/Migrations are then loaded automatically.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $path = dirname((string) (new ReflectionClass($this))->getFileName());

        if (is_file("{$path}/routes.php") && ! $this->app->routesAreCached()) {
            // Admins create the accounts, so email verification is not required.
            Route::middleware(['web', 'auth'])->group("{$path}/routes.php");
        }

        if (is_dir("{$path}/Database/Migrations")) {
            $this->loadMigrationsFrom("{$path}/Database/Migrations");
        }
    }
}
