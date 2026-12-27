<?php

namespace App\Modules\Access\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('access/pages/roles/Index', [
            'roles' => Role::query()->with('permissions')->withCount('users')->orderBy('name')->get()
                ->map(fn (Role $role): array => [
                    ...$this->details($role),
                    'users_count' => (int) $role->getAttribute('users_count'),
                    'locked' => $role->name === User::ADMIN_ROLE,
                    'can_edit' => $this->canEdit($request->user(), $role),
                ]),
            'permissions' => PermissionName::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('access/pages/roles/Form', ['role' => null, 'permissions' => $this->grantable($request->user())]);
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $this->validated($request);

        Role::create(['name' => $input['name']])->syncPermissions($input['permissions']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Role added.']);

        return to_route('roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        abort_unless($this->canEdit($request->user(), $role), 403);

        return Inertia::render('access/pages/roles/Form', [
            'role' => $this->details($role),
            'permissions' => $this->grantable($request->user()),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($this->canEdit($request->user(), $role), 403);
        $input = $this->validated($request, $role);

        $role->update(['name' => $input['name']]);
        $role->syncPermissions($input['permissions']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Role updated.']);

        return to_route('roles.index');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless($this->canEdit($request->user(), $role), 403);

        if ($role->users()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Some users still have this role.']);

            return back();
        }

        $role->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Role deleted.']);

        return to_route('roles.index');
    }

    /** @return array{name: string, permissions: list<string>} */
    private function validated(Request $request, ?Role $role = null): array
    {
        /** @var array{name: string, permissions: list<string>} $input */
        $input = $request->validate([
            'name' => ['required', 'string', 'max:50', 'lowercase', Rule::unique('roles', 'name')->ignore($role?->getKey())],
            'permissions' => ['present', 'array'],
            'permissions.*' => [Rule::enum(PermissionName::class)],
        ]);

        $input['permissions'] = PermissionName::withRequired($input['permissions']);

        foreach ($input['permissions'] as $permission) {
            if (! $request->user()->can($permission)) {
                throw ValidationException::withMessages([
                    'permissions' => 'You cannot give a role more access than your own.',
                ]);
            }
        }

        return $input;
    }

    private function canEdit(User $actor, Role $role): bool
    {
        return $role->name !== User::ADMIN_ROLE && $actor->canAssignRole($role);
    }

    /** @return list<array{name: string, label: string}> */
    private function grantable(User $actor): array
    {
        return array_values(array_filter(
            PermissionName::options(),
            fn (array $permission): bool => $actor->can($permission['name']),
        ));
    }

    /** @return array<string, mixed> */
    private function details(Role $role): array
    {
        return [
            'id' => $role->getKey(),
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ];
    }
}
