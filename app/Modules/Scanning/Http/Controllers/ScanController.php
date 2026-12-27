<?php

namespace App\Modules\Scanning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Events\Enums\EventType;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Http\Concerns\HandlesScans;
use App\Modules\Scanning\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScanController extends Controller
{
    use HandlesScans;

    public function __construct(private readonly ScanService $scans) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user->canAny([
            PermissionName::ScanAttendance->value,
            PermissionName::AwardPoints->value,
        ]), 403);

        return Inertia::render('scanning/pages/Scan', [
            'events' => Event::query()->where('type', EventType::Outreach)->scannable()->latest('event_date')->latest('id')
                ->get(['id', 'name', 'event_date']),
            'selectedEventId' => $request->integer('event') ?: null,
            'presets' => config()->array('outreach.point_presets'),
            'maxPoints' => config()->integer('outreach.max_points_per_scan'),
        ]);
    }

    public function attendance(Request $request, Event $event): JsonResponse
    {
        $student = $this->student($request);
        $attendance = $this->scans->markPresent($event, $student, $request->user());

        return $attendance->wasRecentlyCreated
            ? $this->result($student, 'success', 'Marked present', route('attendances.destroy', $attendance, false))
            : $this->result($student, 'info', 'Already marked present');
    }

    public function award(Request $request, Event $event): JsonResponse
    {
        $points = $this->points($request);
        $student = $this->student($request);
        $transaction = $this->scans->award($event, $student, $request->user(), $points, $this->requestId($request));

        return $this->result($student, 'success', "+{$points} points", route('point-transactions.destroy', $transaction, false));
    }
}
