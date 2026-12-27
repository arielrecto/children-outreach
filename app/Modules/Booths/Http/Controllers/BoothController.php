<?php

namespace App\Modules\Booths\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Http\Requests\BoothRequest;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Enums\EventType;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Scanning\Services\ScanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BoothController extends Controller
{
    /**
     * The booths this user can run, newest bazaar first.
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()->canAny([
            PermissionName::RunBooths->value,
            PermissionName::ManageEvents->value,
        ]), 403);

        return Inertia::render('booths/pages/Index', [
            'booths' => Booth::query()
                ->runnableBy($request->user())
                ->with(['event', 'merchants'])
                ->orderByDesc(Event::query()->select('event_date')->whereColumn('events.id', 'booths.event_id'))
                ->orderBy('name')->orderBy('id')
                ->paginate(25)
                ->through(fn (Booth $booth): array => [
                    ...$this->details($booth),
                    'merchants' => $booth->merchants->pluck('name'),
                ]),
        ]);
    }

    /**
     * The page a merchant works from during the bazaar.
     */
    public function show(Request $request, Booth $booth, ScanService $scans): Response
    {
        $user = $request->user();
        abort_unless($booth->canBeRunBy($user), 403);

        $valid = fn () => $booth->pointTransactions()->whereNull('voided_at');

        return Inertia::render('booths/pages/Show', [
            'booth' => $this->details($booth),
            'items' => $booth->items()->orderBy('points')->orderBy('name')->get(['id', 'name', 'points']),
            'maxPoints' => config()->integer('outreach.max_points_per_scan'),
            'totals' => fn (): array => [
                'points' => abs((int) $valid()->sum('points')),
                'scans' => $valid()->count(),
            ],
            'transactions' => fn () => $booth->pointTransactions()->with(['student', 'user'])->latest('id')->paginate(30)
                ->through(fn (PointTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'student' => $transaction->student?->full_name,
                    'item' => $transaction->item,
                    'points' => $transaction->points,
                    'by' => $transaction->user?->name,
                    'at' => $transaction->created_at->format('M j, g:i A'),
                    'voided' => $transaction->voided_at !== null,
                    'can_undo' => $transaction->voided_at === null
                        && $transaction->year === now()->year
                        && $scans->canUndo($transaction->user_id, $transaction->created_at, $user),
                ]),
        ]);
    }

    public function create(Event $event): Response
    {
        $this->ensureBazaar($event);

        return Inertia::render('booths/pages/Form', [
            'event' => $event->only('id', 'name'),
            'booth' => null,
            'merchants' => BoothRequest::availableMerchants(),
        ]);
    }

    public function store(BoothRequest $request, Event $event): RedirectResponse
    {
        $this->ensureBazaar($event);

        $booth = $event->booths()->create($request->safe()->except('merchants'));
        $booth->merchants()->sync($request->validated('merchants'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$booth->name} added."]);

        return to_route('events.show', $event);
    }

    public function edit(Booth $booth): Response
    {
        $available = BoothRequest::availableMerchants();

        return Inertia::render('booths/pages/Form', [
            'event' => $booth->event()->firstOrFail()->only('id', 'name'),
            'booth' => [
                ...$booth->only('id', 'name', 'type', 'is_open'),
                'merchants' => $booth->merchants->pluck('id')
                    ->intersect($available->pluck('id'))->values(),
                'can_delete' => $booth->pointTransactions()->doesntExist(),
            ],
            'merchants' => $available,
        ]);
    }

    public function update(BoothRequest $request, Booth $booth): RedirectResponse
    {
        $booth->update($request->safe()->except('merchants'));
        $booth->merchants()->sync($request->validated('merchants'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Booth updated.']);

        return to_route('events.show', $booth->event_id);
    }

    public function destroy(Booth $booth): RedirectResponse
    {
        if ($booth->pointTransactions()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Students were already scanned at this booth. Close it instead.']);

            return back();
        }

        $booth->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Booth deleted.']);

        return to_route('events.show', $booth->event_id);
    }

    private function ensureBazaar(Event $event): void
    {
        abort_unless($event->type === EventType::Bazaar, 404);
    }

    /** @return array<string, mixed> */
    private function details(Booth $booth): array
    {
        $event = $booth->event ?? abort(404);

        return [
            ...$booth->only('id', 'name', 'type'),
            'gives_points' => $booth->type->givesPoints(),
            'event' => [...$event->only('id', 'name'), 'event_date' => $event->event_date->toDateString()],
            'can_scan' => $booth->is_open && $event->is_open && $event->hasStarted(),
        ];
    }
}
