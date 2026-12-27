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

        $new = [];

        foreach (PermissionName::cases() as $permission) {
            if (Permission::findOrCreate($permission->value)->wasRecentlyCreated) {
                $new[] = $permission->value;
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(User::ADMIN_ROLE);

        foreach (PermissionName::roleDefaults() as $name => $permissions) {
            $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(array_column($permissions, 'value'));
            }
        }

        $this->grantNewPermissions($new);
    }

    /**
     * After an update, give existing roles the permissions that did not exist
     * before, where they are a default or needed by what the role already does.
     *
     * @param  list<string>  $new
     */
    private function grantNewPermissions(array $new): void
    {
        foreach (Role::query()->with('permissions')->where('name', '!=', User::ADMIN_ROLE)->get() as $role) {
            $wanted = [
                ...PermissionName::withRequired(array_values($role->permissions->map(fn ($permission): string => $permission->name)->all())),
                ...array_column(PermissionName::roleDefaults()[$role->name] ?? [], 'value'),
            ];

            $role->givePermissionTo(array_values(array_intersect($new, $wanted)));
        }
    }
}
