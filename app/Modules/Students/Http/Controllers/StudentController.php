<?php

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Students\Http\Requests\StudentRequest;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $status = $filters['status'] ?? 'active';

        return Inertia::render('students/pages/Index', [
            'filters' => ['search' => $filters['search'] ?? '', 'status' => $status],
            'students' => Student::query()
                ->where('is_active', $status === 'active')
                ->search($filters['search'] ?? null)
                ->withBalance()
                ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Student $student): array => [
                    'id' => $student->id,
                    'student_number' => $student->student_number,
                    'full_name' => $student->full_name,
                    'photo_url' => $student->photoUrl(),
                    'guardian_name' => $student->guardian_name,
                    'balance' => (int) $student->getAttribute('balance'),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('students/pages/Form', ['student' => null]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $student = Student::query()->create($request->safe()->except('photo'));
        $this->savePhoto($request, $student);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$student->full_name} added. ID: {$student->student_number}"]);

        return to_route('students.show', $student);
    }

    public function show(Request $request, Student $student): Response
    {
        return Inertia::render('students/pages/Show', [
            'student' => [
                ...$this->details($student),
                'age' => $student->birthdate?->age,
                // The QR code works like the card itself, so not everyone sees it.
                'qr' => $request->user()->canAny([PermissionName::PrintStudentIds->value, PermissionName::ManageStudents->value])
                    ? QrCode::svg($student->qr_token)
                    : null,
                'balance' => $student->balance(),
            ],
            'year' => now()->year,
            'yearTotals' => $student->pointTransactions()->whereNull('voided_at')
                ->selectRaw('year, sum(case when points > 0 then points else 0 end) as earned, sum(case when points < 0 then -points else 0 end) as spent')
                ->groupBy('year')->orderByDesc('year')->toBase()->get()
                ->map(fn (object $row): array => array_map(intval(...), (array) $row)),
            'attendances' => $student->attendances()->with('event')->latest('id')->limit(50)->get()
                ->map(fn (Attendance $attendance): array => [
                    'id' => $attendance->id,
                    'event' => $attendance->event?->only('id', 'name'),
                    'at' => $attendance->created_at->format('M j, Y g:i A'),
                ]),
            'transactions' => $student->pointTransactions()->with(['event', 'user', 'booth'])->latest('id')->limit(50)->get()
                ->map(fn (PointTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'event' => $transaction->event?->only('id', 'name'),
                    'booth' => $transaction->boothLabel(),
                    'points' => $transaction->points,
                    'by' => $transaction->user?->name,
                    'at' => $transaction->created_at->format('M j, Y g:i A'),
                    'voided' => $transaction->voided_at !== null,
                    'expired' => $transaction->year !== now()->year,
                ]),
        ]);
    }

    public function edit(Student $student): Response
    {
        return Inertia::render('students/pages/Form', ['student' => $this->details($student)]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->safe()->except('photo'));
        $this->savePhoto($request, $student);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Student updated.']);

        return to_route('students.show', $student);
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->attendances()->exists() || $student->pointTransactions()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'This student has attendance or points. Mark them inactive instead.']);

            return back();
        }

        $photo = $student->photo_path;
        $student->delete();

        if ($photo !== null) {
            Storage::disk('local')->delete($photo);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Student deleted.']);

        return to_route('students.index');
    }

    /**
     * For a lost card: the old QR code stops working, the points stay.
     */
    public function replaceQrCode(Student $student): RedirectResponse
    {
        $student->qr_token = Student::newQrToken();
        $student->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'New QR code made. Print the new ID; the old one no longer works.']);

        return back();
    }

    private function savePhoto(StudentRequest $request, Student $student): void
    {
        $path = $request->file('photo')?->store('student-photos', 'local');

        if (! is_string($path)) {
            return;
        }

        $old = $student->photo_path;
        $student->photo_path = $path;
        $student->save();

        if ($old !== null) {
            Storage::disk('local')->delete($old);
        }
    }

    /** @return array<string, mixed> */
    private function details(Student $student): array
    {
        return [
            ...$student->only([
                'id', 'student_number', 'first_name', 'last_name', 'full_name', 'gender',
                'guardian_name', 'guardian_phone', 'address', 'is_active',
            ]),
            'birthdate' => $student->birthdate?->toDateString(),
            'photo_url' => $student->photoUrl(),
        ];
    }
}
