<?php

namespace App\Modules\Scanning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    /**
     * Undo a scan, from the scanner (JSON) or an event page.
     */
    public function destroy(Request $request, Attendance $attendance, ScanService $scans): JsonResponse|RedirectResponse
    {
        $scans->removeAttendance($attendance, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Attendance undone']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Attendance undone.']);

        return back();
    }
}
