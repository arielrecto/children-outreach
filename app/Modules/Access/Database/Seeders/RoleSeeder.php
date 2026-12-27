<?php

namespace App\Modules\Access\Database\Seeders;

use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Safe to run again: it adds new permissions, removes retired ones, and
     * never undoes changes an admin made to a role.
     */
    public function run(): void
    {
        Permission::query()->whereNotIn('name', array_column(PermissionName::cases(), 'value'))->delete();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(User::ADMIN_ROLE);

        foreach (PermissionName::roleDefaults() as $name => $permissions) {
            $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(array_column($permissions, 'value'));
            }
        }
    }
}
