<?php

namespace App\Modules\Scanning\Http\Concerns;

use App\Modules\Scanning\Services\ScanService;
use App\Modules\Students\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What every scanning endpoint reads from the scanner and sends back to it.
 *
 * @property-read ScanService $scans
 */
trait HandlesScans
{
    private function student(Request $request): Student
    {
        /** @var array{code?: string, student_number?: string} $input */
        $input = $request->validate([
            'code' => ['required_without:student_number', 'string', 'max:255'],
            'student_number' => ['required_without:code', 'string', 'max:50'],
        ]);

        return $this->scans->findStudent($input['code'] ?? null, $input['student_number'] ?? null);
    }

    private function requestId(Request $request): ?string
    {
        $request->validate(['request_id' => ['nullable', 'uuid']]);

        return $request->input('request_id');
    }

    private function points(Request $request): int
    {
        $request->validate([
            'points' => ['required', 'integer', 'min:1', 'max:'.config()->integer('outreach.max_points_per_scan')],
        ]);

        return $request->integer('points');
    }

    private function result(Student $student, string $status, string $message, ?string $undoUrl = null): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'undo_url' => $undoUrl,
            'student' => [
                'full_name' => $student->full_name,
                'student_number' => $student->student_number,
                'balance' => $student->balance(),
            ],
        ]);
    }
}
