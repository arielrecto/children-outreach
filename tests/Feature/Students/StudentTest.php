<?php

use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Services\ScanService;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\QrCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAs($this->admin = userWithRole('admin')));

test('a new student gets a unique id and qr code', function () {
    foreach (['Ana', 'Ben'] as $name) {
        $this->post(route('students.store'), ['first_name' => $name, 'last_name' => 'Cruz', 'is_active' => true])
            ->assertSessionHasNoErrors()->assertRedirect();
    }

    [$ana, $ben] = Student::orderBy('id')->get();
    expect($ana->student_number)->toMatch('/^COS-\d{4}-\d{5}$/')
        ->and($ben->student_number)->not->toBe($ana->student_number)
        ->and($ben->qr_token)->not->toBe($ana->qr_token);
});

test('photos are private', function () {
    Storage::fake('local');
    $this->post(route('students.store'), [
        'first_name' => 'Ana', 'last_name' => 'Cruz', 'is_active' => true,
        'photo' => UploadedFile::fake()->image('ana.jpg'),
    ])->assertSessionHasNoErrors();
    $student = Student::first();

    $this->get($student->photoUrl())->assertOk();
    auth()->logout();
    $this->get($student->photoUrl())->assertRedirect(route('login'));
});

test('id cards show every active student or only the chosen ones', function () {
    [$a, $b] = Student::factory(2)->create();
    Student::factory()->create(['is_active' => false]);

    $this->get(route('students.id-cards'))
        ->assertInertia(fn (Assert $page) => $page->component('students/pages/IdCards')->has('cards.data', 2));
    $this->get(route('students.id-cards', ['ids' => [$b->id]]))
        ->assertInertia(fn (Assert $page) => $page->has('cards.data', 1)
            ->where('cards.data.0.student_number', $b->student_number)
            ->where('cards.data.0.qr', QrCode::svg($b->qr_token)));
});

test('replacing a qr code disables the old one', function () {
    $student = Student::factory()->create();
    $old = $student->qr_token;
    $this->post(route('students.qr-code', $student));
    $event = Event::factory()->create();

    $this->postJson(route('scan.attendance', $event), ['code' => $old])->assertUnprocessable();
    $this->postJson(route('scan.attendance', $event), ['code' => $student->refresh()->qr_token])->assertOk();
});

test('students and events with history cannot be deleted', function () {
    $student = Student::factory()->create();
    $event = Event::factory()->create();
    app(ScanService::class)->award($event, $student, $this->admin, 5);

    $this->delete(route('students.destroy', $student));
    $this->delete(route('events.destroy', $event));
    $this->assertModelExists($student);
    $this->assertModelExists($event);

    $unused = Student::factory()->create();
    $this->delete(route('students.destroy', $unused))->assertRedirect(route('students.index'));
    $this->assertModelMissing($unused);
});

test('students can be searched by name or id', function () {
    $ana = Student::factory()->create(['first_name' => 'Anabel', 'last_name' => 'Cruz']);
    Student::factory()->create(['first_name' => 'Ben', 'last_name' => 'Reyes']);

    foreach (['anabel cruz', $ana->student_number] as $search) {
        $this->get(route('students.index', ['search' => $search]))
            ->assertInertia(fn (Assert $page) => $page->has('students.data', 1)->where('students.data.0.id', $ana->id));
    }
});

test('every page renders for an admin', function () {
    $student = Student::factory()->create();
    $event = Event::factory()->create();
    app(ScanService::class)->award($event, $student, $this->admin, 5);

    foreach ([
        route('dashboard'), route('scan'),
        route('students.index'), route('students.create'), route('students.show', $student), route('students.edit', $student),
        route('events.index'), route('events.create'), route('events.show', $event), route('events.edit', $event),
        route('users.index'), route('users.create'), route('users.edit', $this->admin),
        route('roles.index'), route('roles.create'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

test('a changed event type is refused after scans', function () {
    $event = Event::factory()->create();
    app(ScanService::class)->markPresent($event, Student::factory()->create(), $this->admin);

    $this->put(route('events.update', $event), [
        'type' => 'bazaar', 'name' => 'X', 'event_date' => '2026-01-01', 'is_open' => true,
    ])->assertSessionHasErrors('type');
});
