<?php

use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Scanning\Services\ScanService;
use App\Modules\Students\Models\Student;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->admin = userWithRole('admin');
    $this->merchant = userWithRole('merchant');
    $this->gamer = userWithRole('merchant');
    $this->bazaar = Event::factory()->bazaar()->create();
    $this->food = Booth::factory()->for($this->bazaar)->create();
    $this->food->merchants()->attach($this->merchant);
    $this->game = Booth::factory()->game()->for($this->bazaar)->create();
    $this->game->merchants()->attach($this->gamer);
    $this->student = Student::factory()->create();

    $this->scan = fn (Booth $booth, array $data) => $this->postJson(
        route('booths.scan', $booth),
        ['code' => $this->student->qr_token, ...$data],
    );
});

test('points won at a game booth can be spent at another booth', function () {
    $this->actingAs($this->merchant);
    ($this->scan)($this->food, ['points' => 5])->assertUnprocessable();

    $this->actingAs($this->gamer);
    ($this->scan)($this->game, ['points' => 8])->assertOk()->assertJsonPath('student.balance', 8);

    $this->actingAs($this->merchant);
    ($this->scan)($this->food, ['points' => 5])->assertOk()->assertJsonPath('student.balance', 3);

    expect(PointTransaction::orderBy('id')->pluck('booth_id')->all())->toBe([$this->game->id, $this->food->id]);
});

test('selling an item uses the price saved for it', function () {
    app(ScanService::class)->atBooth($this->game, $this->student, $this->gamer, 50);
    $this->actingAs($this->merchant);
    $this->post(route('booths.items.store', $this->food), ['name' => 'Burger', 'points' => 10])->assertSessionHasNoErrors();
    $burger = $this->food->items()->first();

    ($this->scan)($this->food, ['item_id' => $burger->id, 'points' => 1])->assertOk()
        ->assertJsonPath('message', 'Burger: Spent 10 points')->assertJsonPath('student.balance', 40);

    $this->delete(route('booths.items.destroy', [$this->food, $burger]));
    ($this->scan)($this->food, ['item_id' => $burger->id, 'points' => 1])->assertUnprocessable();
    expect(PointTransaction::latest('id')->first()->item)->toBe('Burger');
});

test('merchants can only run their own booths', function () {
    $prize = $this->game->items()->create(['name' => 'Win', 'points' => 10]);
    $this->actingAs($this->merchant);

    $this->get(route('booths.show', $this->game))->assertForbidden();
    ($this->scan)($this->game, ['points' => 5])->assertForbidden();
    $this->postJson(route('booths.balance', $this->game), ['code' => $this->student->qr_token])->assertForbidden();
    $this->post(route('booths.items.store', $this->game), ['name' => 'X', 'points' => 1])->assertForbidden();
    $this->delete(route('booths.items.destroy', [$this->game, $prize]))->assertForbidden();
    // Another booth's item cannot be used or removed through your own booth.
    $this->delete(route('booths.items.destroy', [$this->food, $prize]))->assertNotFound();
    ($this->scan)($this->food, ['item_id' => $prize->id])->assertUnprocessable();

    $this->get(route('booths.index'))
        ->assertInertia(fn (Assert $page) => $page->has('booths.data', 1)->where('booths.data.0.id', $this->food->id));
});

test('merchants cannot see students, events or set up booths', function () {
    $this->actingAs($this->merchant);

    foreach ([
        route('students.index'), route('students.show', $this->student), route('events.index'), route('scan'),
        route('events.booths.create', $this->bazaar), route('booths.edit', $this->food), route('users.index'),
    ] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->put(route('booths.update', $this->food), [])->assertForbidden();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('booths', 1)->where('stats', null)->where('topStudents', [])->where('openEvents', []));
});

test('losing the assignment or the role ends access', function () {
    $this->actingAs($this->merchant);
    $this->food->merchants()->detach($this->merchant);
    $this->get(route('booths.show', $this->food))->assertForbidden();

    $this->food->merchants()->attach($this->merchant);
    $this->merchant->syncRoles(['teacher']);
    $this->get(route('booths.show', $this->food))->assertForbidden();
});

test('closed booths and bazaars do not scan', function () {
    $this->actingAs($this->gamer);
    $this->game->update(['is_open' => false]);
    ($this->scan)($this->game, ['points' => 5])->assertUnprocessable();

    $this->game->update(['is_open' => true]);
    $this->bazaar->update(['is_open' => false]);
    ($this->scan)($this->game, ['points' => 5])->assertUnprocessable();
    expect(PointTransaction::count())->toBe(0);
});

test('a prize that was already spent cannot be undone', function () {
    $this->actingAs($this->gamer);
    $undo = ($this->scan)($this->game, ['points' => 8])->json('undo_url');
    app(ScanService::class)->atBooth($this->food, $this->student, $this->merchant, 5);

    $this->deleteJson($undo)->assertUnprocessable();
    expect($this->student->balance())->toBe(3);
});

test('admins set up booths and choose merchants', function () {
    $this->actingAs($this->admin);
    $data = ['type' => 'items', 'name' => 'Toys', 'is_open' => true, 'merchants' => [$this->merchant->id]];

    $this->post(route('events.booths.store', $this->bazaar), $data)->assertSessionHasNoErrors();
    $toys = Booth::firstWhere('name', 'Toys');
    expect($toys->merchants->pluck('id')->all())->toBe([$this->merchant->id]);

    $this->put(route('booths.update', $toys), [...$data, 'merchants' => []])->assertSessionHasNoErrors();
    expect($toys->merchants()->count())->toBe(0);
    $this->get(route('booths.edit', $toys))->assertInertia(fn (Assert $page) => $page->where('booth.merchants', []));
    $this->get(route('booths.edit', $this->food))->assertInertia(fn (Assert $page) => $page->where('booth.merchants', [$this->merchant->id]));

    // Only users whose role runs booths can be chosen.
    $this->put(route('booths.update', $toys), [...$data, 'merchants' => [userWithRole('teacher')->id]])
        ->assertSessionHasErrors('merchants.0');
    $this->post(route('events.booths.store', Event::factory()->create()), $data)->assertNotFound();

    $this->delete(route('booths.destroy', $toys));
    $this->assertModelMissing($toys);
});

test('a booth with history keeps its type and cannot be deleted', function () {
    app(ScanService::class)->atBooth($this->game, $this->student, $this->gamer, 5);
    $this->actingAs($this->admin);

    $this->put(route('booths.update', $this->game), ['type' => 'food', 'name' => 'X', 'is_open' => true, 'merchants' => []])
        ->assertSessionHasErrors('type');
    $this->delete(route('booths.destroy', $this->game));
    $this->assertModelExists($this->game);
});

test('a bazaar with booths stays a bazaar and can be deleted while unused', function () {
    $this->actingAs($this->admin);
    $this->put(route('events.update', $this->bazaar), [
        'type' => 'outreach', 'name' => 'X', 'event_date' => '2026-01-01', 'is_open' => true,
    ])->assertSessionHasErrors('type');

    $this->delete(route('events.destroy', $this->bazaar));
    $this->assertModelMissing($this->bazaar);
    $this->assertModelMissing($this->food);
});

test('booth pages and totals render', function () {
    app(ScanService::class)->atBooth($this->game, $this->student, $this->gamer, 9, 'First place');
    app(ScanService::class)->atBooth($this->food, $this->student, $this->merchant, 4);
    $this->actingAs($this->admin);

    $this->get(route('events.show', $this->bazaar))->assertInertia(fn (Assert $page) => $page
        ->has('booths', 2)->where('totals.given', 9)->where('totals.spent', 4)
        ->where('transactions.data.1.booth', 'Ring Toss · First place'));
    $this->get(route('booths.show', $this->game))->assertInertia(fn (Assert $page) => $page
        ->component('booths/pages/Show')->where('totals.points', 9)->has('transactions.data', 1));
    $this->get(route('booths.edit', $this->game))->assertOk();
    $this->get(route('events.booths.create', $this->bazaar))->assertOk();
    $this->get(route('booths.index'))->assertInertia(fn (Assert $page) => $page->has('booths.data', 2));
});

test('resending a booth scan works after the item is gone or the booth closed', function () {
    app(ScanService::class)->atBooth($this->game, $this->student, $this->gamer, 50);
    $burger = $this->food->items()->create(['name' => 'Burger', 'points' => 10]);
    $this->actingAs($this->merchant);
    $sale = ['item_id' => $burger->id, 'points' => 10, 'request_id' => fake()->uuid()];
    ($this->scan)($this->food, $sale)->assertOk();

    $burger->delete();
    $this->food->update(['is_open' => false]);
    ($this->scan)($this->food, $sale)->assertOk()
        ->assertJsonPath('message', 'Burger: Spent 10 points')->assertJsonPath('student.balance', 40);
});

test('resending a scan that was undone is not reported as a success', function () {
    $this->actingAs($this->gamer);
    $prize = ['points' => 5, 'request_id' => fake()->uuid()];
    $this->deleteJson(($this->scan)($this->game, $prize)->json('undo_url'))->assertOk();

    ($this->scan)($this->game, $prize)->assertUnprocessable();
    expect($this->student->balance())->toBe(0);
});

test('balances cannot be looked up at a closed booth', function () {
    $this->food->update(['is_open' => false]);

    $this->actingAs($this->merchant)
        ->postJson(route('booths.balance', $this->food), ['code' => $this->student->qr_token])
        ->assertUnprocessable();
});

test('merchants undo only their own scans from today', function () {
    $this->travelTo('2026-12-27 10:00:00');
    $this->bazaar->update(['event_date' => '2026-12-27']);
    $this->actingAs($this->gamer);
    $undo = ($this->scan)($this->game, ['points' => 5])->json('undo_url');

    $this->actingAs($this->merchant)->deleteJson($undo)->assertForbidden();
    $this->travel(1)->days();
    $this->actingAs($this->gamer)->deleteJson($undo)->assertForbidden();
    expect($this->student->balance())->toBe(5);
});

test('deleting a merchant keeps their scans', function () {
    app(ScanService::class)->atBooth($this->game, $this->student, $this->gamer, 5);
    $this->gamer->delete();

    $this->actingAs($this->admin)->get(route('booths.show', $this->game))->assertOk();
    expect($this->student->balance())->toBe(5);
});

test('the booth form works before new permissions are seeded', function () {
    $this->actingAs($this->admin);
    Permission::query()->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->get(route('events.booths.create', $this->bazaar))->assertOk();
});
