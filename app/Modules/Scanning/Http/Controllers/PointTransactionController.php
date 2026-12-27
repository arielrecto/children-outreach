<?php

namespace App\Modules\Scanning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Scanning\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PointTransactionController extends Controller
{
    /**
     * Undo a scan, from the scanner (JSON) or an event page.
     */
    public function destroy(Request $request, PointTransaction $pointTransaction, ScanService $scans): JsonResponse|RedirectResponse
    {
        $scans->void($pointTransaction, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Points undone']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Points undone.']);

        return back();
    }
}
