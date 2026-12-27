<?php

namespace App\Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Http\Requests\EventRequest;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Scanning\Services\ScanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('events/pages/Index', [
            'events' => Event::query()
                ->withCount('attendances')
                ->latest('event_date')->latest('id')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): Response
    {
        $validator = Validator::make($request->query(), ['date' => EventRequest::dateRules($request->user())]);

        return Inertia::render('events/pages/Form', [
            'event' => null,
            'today' => today()->toDateString(),
            'date' => $validator->passes() ? $request->query('date') : null,
        ]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = Event::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$event->name} added."]);

        return to_route('events.show', $event);
    }

    public function show(Request $request, Event $event, ScanService $scans): Response
    {
        $user = $request->user();
        $canSeeStudents = $user->can(PermissionName::ViewStudents->value);

        return Inertia::render('events/pages/Show', [
            'event' => $event,
            'canScanNow' => $event->is_open && $event->hasStarted(),
            'totals' => [
                'present' => $event->attendances()->count(),
                'given' => (int) $event->pointTransactions()->whereNull('voided_at')->where('points', '>', 0)->sum('points'),
                'spent' => abs((int) $event->pointTransactions()->whereNull('voided_at')->where('points', '<', 0)->sum('points')),
            ],
            'booths' => $event->booths()->with('merchants')
                ->withSum(['pointTransactions as points' => fn ($transactions) => $transactions->whereNull('voided_at')], 'points')
                ->orderBy('name')->get()
                ->map(fn (Booth $booth): array => [
                    ...$booth->only('id', 'name', 'type', 'is_open'),
                    'merchants' => $booth->merchants->pluck('name'),
                    'points' => abs((int) $booth->getAttribute('points')),
                ]),
            'canChange' => $event->canBeChangedBy($user),
            'canDelete' => $this->canDelete($event, $user),
            'attendances' => ! $canSeeStudents ? null : $event->attendances()->with(['student', 'user'])->latest('id')
                ->paginate(50, pageName: 'attendance_page')->withQueryString()
                ->through(fn (Attendance $attendance): array => [
                    'id' => $attendance->id,
                    'student' => $attendance->student?->only('id', 'full_name', 'student_number'),
                    'by' => $attendance->user?->name,
                    'at' => $attendance->created_at->format('M j, g:i A'),
                    'can_undo' => $scans->canUndo($attendance->user_id, $attendance->created_at, $user),
                ]),
            'transactions' => ! $canSeeStudents ? null : $event->pointTransactions()->with(['student', 'user', 'booth'])->latest('id')
                ->paginate(50, pageName: 'points_page')->withQueryString()
                ->through(fn (PointTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'student' => $transaction->student?->only('id', 'full_name', 'student_number'),
                    'booth' => $transaction->boothLabel(),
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

    public function edit(Request $request, Event $event): Response
    {
        abort_unless($event->canBeChangedBy($request->user()), 403);

        return Inertia::render('events/pages/Form', ['event' => $event, 'today' => today()->toDateString()]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Event updated.']);

        return to_route('events.show', $event);
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->canBeChangedBy($request->user()), 403);

        if ($this->hasHistory($event)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Students were already scanned at this event. Close it instead.']);

            return back();
        }

        // Deleting a bazaar deletes its booths, which planners do not manage.
        abort_unless($this->canDelete($event, $request->user()), 403);

        $event->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Event deleted.']);

        return to_route('events.index');
    }

    private function canDelete(Event $event, User $user): bool
    {
        return ! $this->hasHistory($event)
            && $event->canBeChangedBy($user)
            && ($user->can(PermissionName::ManageEvents->value) || $event->booths()->doesntExist());
    }

    private function hasHistory(Event $event): bool
    {
        return $event->attendances()->exists() || $event->pointTransactions()->exists();
    }
}
