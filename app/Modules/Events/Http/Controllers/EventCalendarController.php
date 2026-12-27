<?php

namespace App\Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Models\Event;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class EventCalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validator = Validator::make($request->query(), ['month' => ['required', 'date_format:Y-m']]);
        $month = $validator->passes()
            ? CarbonImmutable::parse($request->query('month').'-01')
            : CarbonImmutable::today()->startOfMonth();

        $start = $month->startOfWeek(CarbonInterface::SUNDAY);
        $end = $month->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY);

        return Inertia::render('events/pages/Calendar', [
            'title' => $month->format('F Y'),
            'month' => $month->format('Y-m'),
            'previous' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'today' => today()->toDateString(),
            // Whole weeks, Sunday first.
            'days' => array_map(
                fn (CarbonInterface $day): string => $day->toDateString(),
                $start->toPeriod($end)->toArray(),
            ),
            'events' => Event::query()
                ->whereDate('event_date', '>=', $start)
                ->whereDate('event_date', '<=', $end)
                ->orderBy('event_date')->orderBy('id')
                ->get(['id', 'name', 'type', 'event_date', 'location', 'is_open']),
        ]);
    }
}
