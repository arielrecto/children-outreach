<?php

namespace App\Modules\Scanning\Models;

use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Students\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $event_id
 * @property int $student_id
 * @property int|null $user_id
 * @property CarbonImmutable $created_at
 */
#[Fillable(['event_id', 'student_id', 'user_id'])]
class Attendance extends Model
{
    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
