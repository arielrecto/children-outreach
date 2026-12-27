<?php

namespace App\Modules\Access\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Access\Http\Requests\UserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $request->user();

        return Inertia::render('access/pages/users/Index', [
            'users' => User::query()->with('roles.permissions')->orderBy('name')->paginate(25)
                ->through(fn (User $user): array => [
                    ...$this->details($user),
                    'can_edit' => $actor->canManageUser($user),
                    'is_self' => $user->is($actor),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('access/pages/users/Form', [
            'user' => null,
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->email_verified_at = now();
        $user->save();
        $user->syncRoles($request->validated('roles'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} can now log in."]);

        return to_route('users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        abort_unless($request->user()->canManageUser($user), 403);

        return Inertia::render('access/pages/users/Form', [
            'user' => $this->details($user),
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $user->password = $request->string('password')->value();
            $this->logOutEverywhere($user, $request->session()->getId());
        }

        $user->email_verified_at ??= now();
        $user->save();
        $user->syncRoles($request->validated('roles'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User updated.']);

        return to_route('users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canManageUser($user), 403);
        abort_if($user->is($request->user()), 403, 'Delete your own account from Settings.');

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User deleted.']);

        return to_route('users.index');
    }

    /**
     * After a password reset, a lost phone must not stay logged in.
     */
    private function logOutEverywhere(User $user, string $exceptSessionId): void
    {
        $user->setRememberToken(Str::random(60));
        $user->passkeys()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config()->string('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $exceptSessionId)
                ->delete();
        }
    }

    /** @return list<string> */
    private function assignableRoles(User $actor): array
    {
        return array_values(Role::query()->with('permissions')->orderBy('name')->get()
            ->filter(fn (Role $role): bool => $actor->canAssignRole($role))
            ->map(fn (Role $role): string => $role->name)
            ->all());
    }

    /** @return array<string, mixed> */
    private function details(User $user): array
    {
        return [
            ...$user->only('id', 'name', 'email'),
            'roles' => $user->roles->pluck('name'),
        ];
    }
}
