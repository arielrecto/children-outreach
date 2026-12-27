<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Access\Database\Seeders\RoleSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Known passwords, so only on a developer's machine. Elsewhere use
        // "php artisan app:create-admin".
        if (! app()->isLocal()) {
            return;
        }

        foreach (['admin', 'teacher', 'merchant'] as $role) {
            if (User::query()->where('email', "{$role}@example.com")->doesntExist()) {
                User::factory()
                    ->create(['name' => ucfirst($role), 'email' => "{$role}@example.com"])
                    ->assignRole($role);
            }
        }
    }
}
