<?php

namespace App\Modules\Booths\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booths\Models\Booth;
use App\Modules\Booths\Models\BoothItem;
use App\Modules\Scanning\Http\Concerns\HandlesScans;
use App\Modules\Scanning\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BoothScanController extends Controller
{
    use HandlesScans;

    public function __construct(private readonly ScanService $scans) {}

    /**
     * Sell something or hand out a prize: an item, or any number of points.
     * The booth's type decides whether points are taken or given.
     */
    public function store(Request $request, Booth $booth): JsonResponse
    {
        abort_unless($booth->canBeRunBy($request->user()), 403);

        $student = $this->student($request);
        $requestId = $this->requestId($request);
        $transaction = $this->scans->findBoothScan($booth, $student, $request->user(), $requestId);

        if ($transaction === null) {
            $item = $this->item($request, $booth);
            $points = $item === null ? $this->points($request) : $item->points;
            $transaction = $this->scans->atBooth($booth, $student, $request->user(), $points, $item?->name, $requestId);
        }

        $message = $transaction->points > 0
            ? "+{$transaction->points} points"
            : 'Spent '.-$transaction->points.' points';

        return $this->result(
            $student,
            'success',
            $transaction->item === null ? $message : "{$transaction->item}: {$message}",
            route('point-transactions.destroy', $transaction, false),
        );
    }

    public function balance(Request $request, Booth $booth): JsonResponse
    {
        abort_unless($booth->canBeRunBy($request->user()), 403);

        // Otherwise a past merchant could keep looking up students.
        $this->scans->ensureBoothOpen($booth);

        return $this->result($this->student($request), 'info', 'Balance checked');
    }

    private function item(Request $request, Booth $booth): ?BoothItem
    {
        $request->validate(['item_id' => ['nullable', 'integer']]);

        if (! $request->filled('item_id')) {
            return null;
        }

        return $booth->items()->whereKey($request->integer('item_id'))->first()
            ?? throw ValidationException::withMessages(['item_id' => 'This item was removed. Reload the page.']);
    }
}
