<?php

use App\Modules\Access\AccessServiceProvider;
use App\Modules\Booths\BoothsServiceProvider;
use App\Modules\Dashboard\DashboardServiceProvider;
use App\Modules\Events\EventsServiceProvider;
use App\Modules\Scanning\ScanningServiceProvider;
use App\Modules\Students\StudentsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    AccessServiceProvider::class,
    StudentsServiceProvider::class,
    EventsServiceProvider::class,
    ScanningServiceProvider::class,
    BoothsServiceProvider::class,
    DashboardServiceProvider::class,
];
