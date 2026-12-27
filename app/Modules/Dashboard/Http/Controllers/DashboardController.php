<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $canViewStudents = $request->user()->can(PermissionName::ViewStudents->value);
        $canViewEvents = $request->user()->can(PermissionName::ViewEvents->value);

        return Inertia::render('dashboard/pages/Dashboard', [
            'year' => now()->year,
            'stats' => $canViewStudents ? [
                'students' => Student::query()->where('is_active', true)->count(),
                'earned' => (int) PointTransaction::query()->spendable()->where('points', '>', 0)->sum('points'),
                'spent' => (int) abs((int) PointTransaction::query()->spendable()->where('points', '<', 0)->sum('points')),
            ] : null,
            'booths' => $request->user()->can(PermissionName::RunBooths->value)
                ? Booth::query()->runnableBy($request->user())->where('is_open', true)
                    ->whereHas('event', fn ($event) => $event->scannable())
                    ->with('event')->orderBy('name')->limit(20)->get()
                    ->map(fn (Booth $booth): array => [
                        ...$booth->only('id', 'name', 'type'),
                        'event' => $booth->event?->name,
                    ])
                : [],
            'openEvents' => $canViewEvents
                ? Event::query()->scannable()->withCount('attendances')->latest('event_date')->latest('id')->limit(5)->get()
                : [],
            'upcomingEvents' => $canViewEvents
                ? Event::query()->whereDate('event_date', '>', today())->oldest('event_date')->limit(5)->get()
                : [],
            'topStudents' => $canViewStudents
                ? Student::query()->where('is_active', true)->withBalance()
                    ->whereHas('pointTransactions', fn ($transactions) => $transactions->spendable())
                    ->orderByDesc('balance')->limit(5)->get()
                    ->map(fn (Student $student): array => [
                        'id' => $student->id,
                        'full_name' => $student->full_name,
                        'student_number' => $student->student_number,
                        'balance' => (int) $student->getAttribute('balance'),
                    ])
                : [],
        ]);
    }
}
