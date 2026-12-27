<?php

use App\Modules\Events\Models\Event;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-27 10:00:00');
    $this->teacher = userWithRole('teacher');
});

test('guests are sent to the login page', function () {
    $this->get(route('events.calendar'))->assertRedirect(route('login'));
});

test('teachers and admins see the calendar, merchants do not', function () {
    $this->actingAs($this->teacher)->get(route('events.calendar'))->assertOk();
    $this->actingAs(userWithRole('admin'))->get(route('events.calendar'))->assertOk();
    $this->actingAs(userWithRole('merchant'))->get(route('events.calendar'))->assertForbidden();
});

test('the calendar shows the current month in whole weeks', function () {
    $this->actingAs($this->teacher)->get(route('events.calendar'))
        ->assertInertia(fn (Assert $page) => $page->component('events/pages/Calendar')
            ->where('title', 'December 2026')->where('month', '2026-12')->where('today', '2026-12-27')
            ->has('days', 35)->where('days.0', '2026-11-29')->where('days.34', '2027-01-02'));
});

test('today follows Manila time', function () {
    // 17:00 UTC on the 31st is already January 1 in Manila.
    $this->travelTo(new DateTimeImmutable('2026-12-31 17:00:00 UTC'));

    $this->actingAs($this->teacher)->get(route('events.calendar'))
        ->assertInertia(fn (Assert $page) => $page->where('month', '2027-01')->where('today', '2027-01-01'));
});

test('only events in the visible weeks are sent, with only the needed fields', function () {
    foreach (['2027-01-03', '2027-01-02', '2026-12-25', '2026-11-29', '2026-11-28'] as $date) {
        Event::factory()->create(['name' => $date, 'event_date' => $date, 'description' => 'Private note']);
    }
    $closed = Event::factory()->bazaar()->create(['event_date' => '2026-12-25', 'location' => 'Gym', 'is_open' => false]);

    $response = $this->actingAs($this->teacher)->get(route('events.calendar', ['month' => '2026-12']));

    expect(array_column($response->inertiaProps('events'), 'name'))
        ->toBe(['2026-11-29', '2026-12-25', 'Year-end Bazaar', '2027-01-02'])
        ->and($response->inertiaProps('events.2'))->toEqual([
            'id' => $closed->id, 'name' => 'Year-end Bazaar', 'type' => 'bazaar',
            'event_date' => '2026-12-25', 'location' => 'Gym', 'is_open' => false,
        ]);
});

test('previous and next cross the year boundary', function (string $month, string $previous, string $next) {
    $this->actingAs($this->teacher)->get(route('events.calendar', ['month' => $month]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', $month)->where('previous', $previous)->where('next', $next));
})->with([
    'December' => ['2026-12', '2026-11', '2027-01'],
    'January' => ['2027-01', '2026-12', '2027-02'],
]);

test('a bad month shows the current month', function (mixed $month) {
    $this->actingAs($this->teacher)->get(route('events.calendar', ['month' => $month]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('month', '2026-12'));
})->with(['', 'abc', '2026-13', '2026-00', '2026-1', '2026-12-01', '10000-01', [['2026-11']]]);

test('the first and last possible months do not fail', function (string $month) {
    $this->actingAs($this->teacher)->get(route('events.calendar', ['month' => $month]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('month', $month));
})->with(['0000-01', '9999-12']);

test('the add form is filled in with the chosen date', function () {
    $this->actingAs($this->teacher)->get(route('events.create', ['date' => '2027-01-09']))
        ->assertInertia(fn (Assert $page) => $page->component('events/pages/Form')
            ->where('date', '2027-01-09')->where('today', '2026-12-27'));
    $this->get(route('events.create', ['date' => '2026-12-27']))
        ->assertInertia(fn (Assert $page) => $page->where('date', '2026-12-27'));
});

test('a bad date is ignored on the add form', function (mixed $date) {
    $this->actingAs($this->teacher)->get(route('events.create', ['date' => $date]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('date', null)->where('today', '2026-12-27'));
})->with(['', 'abc', '2027-02-30', '2027-1-9', [['2027-01-09']]]);

test('only event managers can start from a past date', function () {
    $url = route('events.create', ['date' => '2026-12-26']);

    $this->actingAs($this->teacher)->get($url)->assertInertia(fn (Assert $page) => $page->where('date', null));
    $this->actingAs(userWithRole('admin'))->get($url)->assertInertia(fn (Assert $page) => $page->where('date', '2026-12-26'));
});
