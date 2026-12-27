<?php

namespace App\Modules\Access;

use App\Models\User;
use App\Modules\Access\Console\CreateAdmin;
use App\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Gate;

class AccessServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Admins can do everything, including permissions added later.
        Gate::before(fn (User $user): ?bool => $user->isAdmin() ? true : null);

        $this->commands([CreateAdmin::class]);
    }
}
