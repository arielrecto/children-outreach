<?php

namespace App\Modules\Scanning\Services;

use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Enums\EventType;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Enums\PointType;
use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Students\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Everything a scan can do. Every rule about points lives here.
 */
class ScanService
{
    /**
     * Find a student from a scanned QR code, or a student ID typed by hand.
     */
    public function findStudent(?string $qrToken, ?string $studentNumber): Student
    {
        $student = $qrToken !== null
            ? Student::query()->where('qr_token', $qrToken)->first()
            : Student::query()->where('student_number', strtoupper(trim((string) $studentNumber)))->first();

        if ($student === null) {
            $this->fail($qrToken !== null
                ? 'This QR code is not a valid student ID.'
                : 'No student has that ID.');
        }

        if (! $student->is_active) {
            $this->fail("{$student->full_name} is marked inactive.");
        }

        return $student;
    }

    public function markPresent(Event $event, Student $student, User $user): Attendance
    {
        $this->ensureScannable($event, EventType::Outreach);

        return Attendance::query()->createOrFirst(
            ['event_id' => $event->id, 'student_id' => $student->id],
            ['user_id' => $user->id],
        );
    }

    /**
     * Give points. A student who earns points was there, so this also marks
     * them present.
     *
     * The request id is made by the scanner. If a reply is lost and the scan
     * is sent again with the same id, the points are not recorded twice.
     */
    public function award(Event $event, Student $student, User $user, int $points, ?string $requestId = null): PointTransaction
    {
        return DB::transaction(function () use ($event, $student, $user, $points, $requestId): PointTransaction {
            $this->lockStudent($student->id);

            return $this->alreadyRecorded($event, $student, $user, $points, $requestId)
                ?? $this->record($event, $student, $user, PointType::Award, $points, $requestId,
                    markedPresent: $this->markPresent($event, $student, $user)->wasRecentlyCreated);
        });
    }

    /**
     * A sale or a prize at a bazaar booth. Game booths give points; every
     * other booth takes them.
     */
    public function atBooth(
        Booth $booth,
        Student $student,
        User $user,
        int $points,
        ?string $item = null,
        ?string $requestId = null,
    ): PointTransaction {
        $event = $this->ensureBoothOpen($booth);

        $gives = $booth->type->givesPoints();

        return DB::transaction(function () use ($event, $booth, $student, $user, $points, $item, $requestId, $gives): PointTransaction {
            $this->lockStudent($student->id);

            if ($recorded = $this->alreadyRecorded($event, $student, $user, $gives ? $points : -$points, $requestId, $booth)) {
                return $recorded;
            }

            if ($gives) {
                return $this->record($event, $student, $user, PointType::Award, $points, $requestId, booth: $booth, item: $item);
            }

            $balance = $student->balance();

            if ($balance < $points) {
                $this->fail("{$student->full_name} has only {$balance} points. {$points} needed.");
            }

            return $this->record($event, $student, $user, PointType::Redemption, -$points, $requestId, booth: $booth, item: $item);
        });
    }

    /**
     * The earlier result of a booth scan that is being sent again. Look for it
     * before anything else: by now the item may be gone or the booth closed.
     */
    public function findBoothScan(Booth $booth, Student $student, User $user, ?string $requestId): ?PointTransaction
    {
        $recorded = $requestId === null ? null : PointTransaction::query()
            ->where('request_id', $requestId)
            ->where('booth_id', $booth->id)
            ->where('student_id', $student->id)
            ->where('user_id', $user->id)
            ->first();

        if ($recorded !== null) {
            $this->ensureNotVoided($recorded);
        }

        return $recorded;
    }

    public function ensureBoothOpen(Booth $booth): Event
    {
        $event = $booth->event()->firstOrFail();
        $this->ensureScannable($event, EventType::Bazaar);

        if (! $booth->is_open) {
            $this->fail("{$booth->name} is closed.");
        }

        return $event;
    }

    public function void(PointTransaction $transaction, User $user): void
    {
        $this->ensureCanUndo($transaction->user_id, $transaction->created_at, $user);

        DB::transaction(function () use ($transaction, $user): void {
            $this->lockStudent($transaction->student_id);
            $transaction->refresh();

            if ($transaction->voided_at !== null) {
                $this->fail('This was already undone.');
            }

            if ($transaction->year !== now()->year) {
                $this->fail('Points from a past year can no longer be changed.');
            }

            if ($transaction->student()->firstOrFail()->balance() - $transaction->points < 0) {
                $this->fail('The student has already spent these points.');
            }

            $transaction->update(['voided_at' => now(), 'voided_by' => $user->id]);

            // Undo the attendance too, if it only came from these points.
            if ($transaction->marked_present && ! $this->hasPoints($transaction->event_id, $transaction->student_id)) {
                Attendance::query()
                    ->where('event_id', $transaction->event_id)
                    ->where('student_id', $transaction->student_id)
                    ->delete();
            }
        });
    }

    public function removeAttendance(Attendance $attendance, User $user): void
    {
        $this->ensureCanUndo($attendance->user_id, $attendance->created_at, $user);

        DB::transaction(function () use ($attendance): void {
            $this->lockStudent($attendance->student_id);

            if ($this->hasPoints($attendance->event_id, $attendance->student_id)) {
                $this->fail('This student has points from this outreach. Undo the points first.');
            }

            $attendance->delete();
        });
    }

    /**
     * Teachers can undo their own scans on the same day; event managers any.
     */
    public function canUndo(?int $ownerId, CarbonImmutable $createdAt, User $user): bool
    {
        return $user->can(PermissionName::ManageEvents->value)
            || ($ownerId === $user->id && $createdAt->isToday());
    }

    private function ensureCanUndo(?int $ownerId, CarbonImmutable $createdAt, User $user): void
    {
        abort_unless($this->canUndo($ownerId, $createdAt, $user), 403, 'You can only undo your own scans from today.');
    }

    private function ensureScannable(Event $event, EventType $type): void
    {
        if ($event->type !== $type) {
            $this->fail($type === EventType::Bazaar
                ? 'Booths only work at a bazaar.'
                : 'Attendance and points are only recorded at an outreach.');
        }

        if (! $event->is_open) {
            $this->fail("{$event->name} is closed.");
        }

        if (! $event->hasStarted()) {
            $this->fail("{$event->name} has not started yet.");
        }
    }

    /**
     * Two stalls must not spend the same points. This has to be the first
     * query of a transaction: MySQL reads old balances otherwise.
     */
    private function lockStudent(int $studentId): void
    {
        Student::query()->whereKey($studentId)->lockForUpdate()->first();
    }

    private function hasPoints(int $eventId, int $studentId): bool
    {
        return PointTransaction::query()
            ->where('event_id', $eventId)
            ->where('student_id', $studentId)
            ->whereNull('voided_at')
            ->exists();
    }

    private function alreadyRecorded(Event $event, Student $student, User $user, int $points, ?string $requestId, ?Booth $booth = null): ?PointTransaction
    {
        if ($requestId === null) {
            return null;
        }

        $recorded = PointTransaction::query()->where('request_id', $requestId)->first();

        if ($recorded !== null && [$recorded->event_id, $recorded->student_id, $recorded->user_id, $recorded->points, $recorded->booth_id]
            !== [$event->id, $student->id, $user->id, $points, $booth?->id]) {
            $this->fail('This scan could not be matched. Please scan again.');
        }

        if ($recorded !== null) {
            $this->ensureNotVoided($recorded);
        }

        return $recorded;
    }

    private function ensureNotVoided(PointTransaction $transaction): void
    {
        if ($transaction->voided_at !== null) {
            $this->fail('This scan was undone. Scan again to record a new one.');
        }
    }

    private function record(
        Event $event,
        Student $student,
        User $user,
        PointType $type,
        int $points,
        ?string $requestId,
        bool $markedPresent = false,
        ?Booth $booth = null,
        ?string $item = null,
    ): PointTransaction {
        return PointTransaction::query()->create([
            'event_id' => $event->id,
            'student_id' => $student->id,
            'user_id' => $user->id,
            'type' => $type,
            'points' => $points,
            'year' => now()->year,
            'request_id' => $requestId,
            'marked_present' => $markedPresent,
            'booth_id' => $booth?->id,
            'item' => $item,
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['code' => $message]);
    }
}
