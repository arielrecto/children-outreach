<?php

use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Students\Models\Student;

beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    $this->teacher = userWithRole('teacher');
    $this->actingAs($this->teacher);
    $this->student = Student::factory()->create();
    $this->outreach = Event::factory()->create();
    $this->bazaar = Event::factory()->bazaar()->create();
    $this->booth = Booth::factory()->for($this->bazaar)->create();
    $this->booth->merchants()->attach($this->teacher->assignRole('merchant'));

    $this->award = fn (int $points) => $this->postJson(
        route('scan.award', $this->outreach),
        ['code' => $this->student->qr_token, 'points' => $points],
    );
    $this->redeem = fn (int $points) => $this->postJson(
        route('booths.scan', $this->booth),
        ['code' => $this->student->qr_token, 'points' => $points],
    );
});

test('scanning marks a student present only once', function () {
    $scan = fn () => $this->postJson(route('scan.attendance', $this->outreach), ['code' => $this->student->qr_token]);

    $scan()->assertOk()->assertJsonPath('status', 'success');
    $scan()->assertOk()->assertJsonPath('status', 'info')->assertJsonPath('undo_url', null);

    expect(Attendance::count())->toBe(1)
        ->and(Attendance::first()->user_id)->toBe($this->teacher->id);
});

test('a student id can be typed when the camera does not work', function () {
    $this->postJson(route('scan.attendance', $this->outreach), ['student_number' => strtolower($this->student->student_number)])
        ->assertOk()->assertJsonPath('status', 'success');
});

test('a qr code holding only the printed student number is refused', function () {
    $this->postJson(route('scan.attendance', $this->outreach), ['code' => $this->student->student_number])
        ->assertJsonValidationErrorFor('code');
});

test('awarding adds points and marks the student present', function () {
    ($this->award)(10)->assertOk()->assertJsonPath('student.balance', 10);
    ($this->award)(5)->assertOk()->assertJsonPath('student.balance', 15);

    expect(Attendance::count())->toBe(1);
});

test('points must be a positive whole number within the limit', function (mixed $points) {
    $this->postJson(route('scan.award', $this->outreach), ['code' => $this->student->qr_token, 'points' => $points])
        ->assertJsonValidationErrorFor('points');
    expect(PointTransaction::count())->toBe(0);
})->with([0, -5, 1.5, 1001, null]);

test('points are spent at a bazaar but never below zero', function () {
    ($this->award)(20);
    ($this->redeem)(15)->assertOk()->assertJsonPath('student.balance', 5);
    ($this->redeem)(6)->assertJsonValidationErrorFor('code');

    expect($this->student->balance())->toBe(5);
});

test('points expire when the year ends', function () {
    $this->travelTo('2026-12-31 23:59:00');
    ($this->award)(50)->assertJsonPath('student.balance', 50);

    $this->travelTo('2027-01-01 00:00:00');
    expect($this->student->balance())->toBe(0);
    ($this->redeem)(1)->assertJsonValidationErrorFor('code');
    ($this->award)(5)->assertJsonPath('student.balance', 5);
    expect(PointTransaction::where('year', 2026)->sum('points'))->toEqual(50);
});

test('each scan type only works at its own kind of event', function () {
    $body = ['code' => $this->student->qr_token, 'points' => 1];

    $this->postJson(route('scan.award', $this->bazaar), $body)->assertUnprocessable();
    $this->postJson(route('scan.attendance', $this->bazaar), $body)->assertUnprocessable();
});

test('closed and future events cannot be scanned', function (array $state) {
    $event = Event::factory()->create($state);

    $this->postJson(route('scan.attendance', $event), ['code' => $this->student->qr_token])->assertUnprocessable();
    expect(Attendance::count())->toBe(0);
})->with([
    'closed' => [['is_open' => false]],
    'future' => [['event_date' => '2026-12-28']],
]);

test('unknown and inactive ids are refused', function () {
    $this->postJson(route('scan.attendance', $this->outreach), ['code' => 'nope'])->assertUnprocessable();

    $this->student->update(['is_active' => false]);
    $this->postJson(route('scan.attendance', $this->outreach), ['code' => $this->student->qr_token])->assertUnprocessable();
});

test('a teacher can undo their own award', function () {
    $undo = ($this->award)(10)->json('undo_url');

    $this->deleteJson($undo)->assertOk();
    expect($this->student->balance())->toBe(0);
    $this->deleteJson($undo)->assertUnprocessable();
});

test('an award cannot be undone after it was spent', function () {
    $undo = ($this->award)(10)->json('undo_url');
    ($this->redeem)(5);

    $this->deleteJson($undo)->assertUnprocessable();
    expect($this->student->balance())->toBe(5);
});

test('undoing a purchase gives the points back', function () {
    ($this->award)(10);
    $this->deleteJson(($this->redeem)(5)->json('undo_url'))->assertOk();
    expect($this->student->balance())->toBe(10);
});

test('teachers cannot undo scans by others or from another day, admins can', function () {
    $undo = ($this->award)(10)->json('undo_url');

    $this->actingAs(userWithRole('teacher'))->deleteJson($undo)->assertForbidden();
    $this->travelTo('2026-12-28 10:00:00');
    $this->actingAs($this->teacher)->deleteJson($undo)->assertForbidden();
    $this->actingAs(userWithRole('admin'))->deleteJson($undo)->assertOk();
});

test('attendance with points cannot be removed until the points are undone', function () {
    $this->postJson(route('scan.attendance', $this->outreach), ['code' => $this->student->qr_token]);
    $undo = ($this->award)(10)->json('undo_url');
    $attendance = Attendance::first();

    $this->deleteJson(route('attendances.destroy', $attendance))->assertUnprocessable();
    $this->deleteJson($undo);
    $this->deleteJson(route('attendances.destroy', $attendance))->assertOk();
    expect(Attendance::count())->toBe(0);
});

test('the balance can be checked without spending', function () {
    ($this->award)(10);
    $this->postJson(route('booths.balance', $this->booth), ['code' => $this->student->qr_token])->assertJsonPath('student.balance', 10);
});

test('resending a scan whose reply was lost does not count twice', function () {
    $id = fake()->uuid();
    $send = fn (string $route, Event|Booth $target, int $points, string $id) => $this->postJson(
        route($route, $target),
        ['code' => $this->student->qr_token, 'points' => $points, 'request_id' => $id],
    );

    $send('scan.award', $this->outreach, 10, $id)->assertOk();
    $send('scan.award', $this->outreach, 10, $id)->assertOk()->assertJsonPath('student.balance', 10);
    $send('scan.award', $this->outreach, 20, $id)->assertUnprocessable();

    // The repeat works even though the balance is now too low for a second one.
    $id = fake()->uuid();
    $send('booths.scan', $this->booth, 10, $id)->assertOk();
    $send('booths.scan', $this->booth, 10, $id)->assertOk()->assertJsonPath('student.balance', 0);

    expect(PointTransaction::count())->toBe(2);
});

test('undoing an award undoes only the attendance it created', function () {
    $undo = ($this->award)(10)->json('undo_url');
    $this->deleteJson($undo)->assertOk();
    expect(Attendance::count())->toBe(0);

    $this->postJson(route('scan.attendance', $this->outreach), ['code' => $this->student->qr_token]);
    $undo = ($this->award)(10)->json('undo_url');
    $this->deleteJson($undo)->assertOk();
    expect(Attendance::count())->toBe(1);
});

test('points from a past year cannot be undone', function () {
    $undo = ($this->award)(10)->json('undo_url');
    $this->travelTo('2027-01-01 09:00:00');

    $this->actingAs(userWithRole('admin'))->deleteJson($undo)->assertUnprocessable();
});
