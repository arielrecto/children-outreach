<?php

use App\Models\User;
use App\Modules\Access\Database\Seeders\RoleSeeder;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Models\Event;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('teachers can view and scan but not manage', function () {
    $this->actingAs(userWithRole('teacher'));
    $student = Student::factory()->create();
    $event = Event::factory()->create();

    foreach ([route('scan'), route('students.index'), route('students.show', $student), route('events.show', $event)] as $url) {
        $this->get($url)->assertOk();
    }
    foreach ([
        route('students.edit', $student), route('students.id-cards'), route('events.edit', $event), route('users.index'), route('roles.index'),
    ] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->put(route('students.update', $student))->assertForbidden();
    $this->delete(route('students.destroy', $student))->assertForbidden();
    $this->delete(route('events.destroy', $event))->assertForbidden();
});

test('a user without a role sees nothing but the dashboard', function () {
    $this->actingAs(User::factory()->create());
    $student = Student::factory()->create();

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('scan'))->assertForbidden();
    $this->get(route('students.show', $student))->assertForbidden();
    $this->postJson(route('scan.award', Event::factory()->create()), ['code' => $student->qr_token, 'points' => 5])->assertForbidden();
});

test('an admin can create a teacher who can log in', function () {
    $this->actingAs(userWithRole('admin'));
    $this->post(route('users.store'), [
        'name' => 'Tess', 'email' => 'Tess@example.com', 'password' => 'secret-pass', 'roles' => ['teacher'],
    ])->assertSessionHasNoErrors();
    auth()->logout();

    $this->post(route('login.store'), ['email' => 'tess@example.com', 'password' => 'secret-pass']);
    $this->assertAuthenticated();
    $this->get(route('scan'))->assertOk();
});

test('a user can hold several roles', function () {
    $user = userWithRole('teacher');
    Role::create(['name' => 'printer'])->givePermissionTo(PermissionName::PrintStudentIds->value);
    $user->assignRole('printer');

    $this->actingAs($user);
    $this->get(route('students.id-cards'))->assertOk();
    $this->get(route('scan'))->assertOk();
});

test('nobody can give out more access than they have', function () {
    $admin = userWithRole('admin');
    Role::create(['name' => 'office'])->givePermissionTo(PermissionName::ManageUsers->value);
    $office = User::factory()->create()->assignRole('office');
    $this->actingAs($office);

    foreach (['admin', 'teacher'] as $role) {
        $this->put(route('users.update', $office), ['name' => 'x', 'email' => $office->email, 'roles' => [$role]])
            ->assertSessionHasErrors('roles');
    }
    $this->put(route('users.update', $admin), ['name' => 'x', 'email' => $admin->email, 'password' => 'hacked-pass', 'roles' => ['office']])
        ->assertForbidden();
    $this->delete(route('users.destroy', $admin))->assertForbidden();
});

test('the last admin cannot be removed', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin);

    $this->put(route('users.update', $admin), ['name' => 'x', 'email' => $admin->email, 'roles' => ['teacher']])
        ->assertSessionHasErrors('roles');
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');
    $this->assertModelExists($admin);
});

test('the admin role is locked and role edits survive reseeding', function () {
    $this->actingAs(userWithRole('admin'));
    $teacher = Role::findByName('teacher');

    $this->put(route('roles.update', Role::findByName('admin')), ['name' => 'x', 'permissions' => []])->assertForbidden();
    $this->put(route('roles.update', $teacher), ['name' => 'teacher', 'permissions' => ['students.view']])->assertSessionHasNoErrors();
    $this->seed(RoleSeeder::class);

    expect($teacher->fresh()->permissions->pluck('name')->all())->toBe(['students.view']);
});

test('the command creates an admin', function () {
    $this->artisan('app:create-admin')
        ->expectsQuestion('Name', 'Pastor')
        ->expectsQuestion('Email', 'pastor@example.com')
        ->expectsQuestion('Password', 'secret-pass')
        ->assertSuccessful();

    expect(User::firstWhere('email', 'pastor@example.com')->isAdmin())->toBeTrue();
});

test('a role manager cannot give roles more access than their own', function () {
    $this->seed(RoleSeeder::class);
    $helper = Role::create(['name' => 'helper'])->givePermissionTo(PermissionName::ManageRoles->value);
    $this->actingAs(User::factory()->create()->assignRole('helper'));
    $all = array_column(PermissionName::cases(), 'value');

    $this->put(route('roles.update', $helper), ['name' => 'helper', 'permissions' => $all])->assertSessionHasErrors('permissions');
    $this->post(route('roles.store'), ['name' => 'boss', 'permissions' => $all])->assertSessionHasErrors('permissions');
    $this->put(route('roles.update', Role::findByName('teacher')), ['name' => 'teacher', 'permissions' => []])->assertForbidden();
    $this->delete(route('roles.destroy', Role::findByName('teacher')))->assertForbidden();
});

test('a manage permission brings its view permission along', function () {
    $this->actingAs(userWithRole('admin'));
    $this->post(route('roles.store'), ['name' => 'office', 'permissions' => ['students.manage', 'events.manage']]);

    expect(Role::findByName('office')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['events.manage', 'events.plan', 'events.view', 'students.create', 'students.manage', 'students.view']);
});

test('changing your own email does not lock you out', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin)->patch(route('profile.update'), ['name' => 'A', 'email' => 'new@example.com'])->assertSessionHasNoErrors();

    $this->get(route('students.index'))->assertOk();
});

test('a password reset by an admin ends the old sessions', function () {
    config(['session.driver' => 'database']);
    $teacher = userWithRole('teacher');
    $token = $teacher->remember_token;
    DB::table('sessions')->insert(['id' => 'old-phone', 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs(userWithRole('admin'))->put(route('users.update', $teacher), [
        'name' => $teacher->name, 'email' => $teacher->email, 'password' => 'brand-new-pass', 'roles' => ['teacher'],
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('sessions', ['id' => 'old-phone']);
    expect($teacher->fresh()->remember_token)->not->toBe($token);
});

test('events without student access show totals but no names', function () {
    $this->seed(RoleSeeder::class);
    Role::create(['name' => 'visitor'])->givePermissionTo(PermissionName::ViewEvents->value);

    $this->actingAs(User::factory()->create()->assignRole('visitor'))
        ->get(route('events.show', Event::factory()->create()))
        ->assertInertia(fn (Assert $page) => $page->where('attendances', null)->where('transactions', null)->has('totals'));
});

test('the qr code on a profile is only for people who handle ids', function () {
    $student = Student::factory()->create();

    $this->actingAs(userWithRole('teacher'))->get(route('students.show', $student))
        ->assertInertia(fn (Assert $page) => $page->where('student.qr', null));
    $this->actingAs(userWithRole('admin'))->get(route('students.show', $student))
        ->assertInertia(fn (Assert $page) => $page->whereType('student.qr', 'string'));
});

test('malformed logins are refused without an error', function () {
    $this->postJson(route('login.store'), ['email' => ['x'], 'password' => 'x'])->assertUnprocessable();
});

test('teachers can add students', function () {
    $this->actingAs(userWithRole('teacher'));

    $this->get(route('students.create'))->assertOk();
    $this->post(route('students.store'), ['first_name' => 'Ana', 'last_name' => 'Cruz', 'is_active' => true])
        ->assertRedirect(route('students.show', Student::first()));
});

test('teachers plan events that are still to come', function () {
    $this->actingAs(userWithRole('teacher'));
    $plan = fn (string $date) => ['type' => 'outreach', 'name' => 'Plan', 'event_date' => $date, 'is_open' => true];
    $tomorrow = today()->addDay()->toDateString();
    $yesterday = today()->subDay()->toDateString();

    $this->post(route('events.store'), $plan($yesterday))->assertSessionHasErrors('event_date');
    $this->post(route('events.store'), $plan($tomorrow))->assertSessionHasNoErrors();
    $event = Event::first();
    $this->get(route('events.edit', $event))->assertOk();
    $this->put(route('events.update', $event), $plan($yesterday))->assertSessionHasErrors('event_date');
    $this->put(route('events.update', $event), [...$plan($tomorrow), 'name' => 'New name'])->assertSessionHasNoErrors();
    $this->delete(route('events.destroy', $event))->assertRedirect(route('events.index'));
    $this->assertModelMissing($event);

    $today = Event::factory()->create();
    $this->put(route('events.update', $today), $plan($tomorrow))->assertForbidden();
    $this->delete(route('events.destroy', $today))->assertForbidden();
});

test('teachers cannot delete a bazaar that has booths', function () {
    $bazaar = Event::factory()->bazaar()->create(['event_date' => today()->addWeek()->toDateString()]);
    Booth::factory()->for($bazaar)->create();

    $this->actingAs(userWithRole('teacher'))->delete(route('events.destroy', $bazaar))->assertForbidden();
    $this->actingAs(userWithRole('admin'))->delete(route('events.destroy', $bazaar))->assertRedirect(route('events.index'));
});

test('an update gives existing roles only the permissions that are new', function () {
    $this->seed(RoleSeeder::class);
    $office = Role::create(['name' => 'office'])->givePermissionTo('students.view', 'students.manage');
    $teacher = Role::findByName('teacher');
    $teacher->revokePermissionTo('points.award');
    Permission::findByName('students.create')->delete();

    $this->seed(RoleSeeder::class);

    expect($office->fresh()->hasPermissionTo('students.create'))->toBeTrue()
        ->and($teacher->fresh()->hasPermissionTo('students.create'))->toBeTrue()
        ->and($teacher->fresh()->hasPermissionTo('points.award'))->toBeFalse()
        ->and(Role::findByName('merchant')->hasPermissionTo('students.create'))->toBeFalse();
});
