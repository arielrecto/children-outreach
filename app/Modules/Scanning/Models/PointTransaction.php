<?php

namespace App\Modules\Scanning\Models;

use App\Models\User;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Enums\PointType;
use App\Modules\Students\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $student_id
 * @property int $event_id
 * @property int|null $user_id
 * @property PointType $type
 * @property int $points Positive when earned, negative when spent.
 * @property int $year
 * @property string|null $request_id
 * @property bool $marked_present Whether this award also marked the student present.
 * @property int|null $booth_id
 * @property string|null $item What was bought or won at the booth.
 * @property CarbonImmutable|null $voided_at
 * @property int|null $voided_by
 * @property CarbonImmutable $created_at
 */
#[Fillable(['student_id', 'event_id', 'user_id', 'type', 'points', 'year', 'request_id', 'marked_present', 'booth_id', 'item', 'voided_at', 'voided_by'])]
class PointTransaction extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => PointType::class,
            'points' => 'integer',
            'year' => 'integer',
            'marked_present' => 'boolean',
            'voided_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Booth, $this> */
    public function booth(): BelongsTo
    {
        return $this->belongsTo(Booth::class);
    }

    /**
     * Where the points came from or went, such as "Food Stall · Burger".
     */
    public function boothLabel(): ?string
    {
        return implode(' · ', array_filter([$this->booth?->name, $this->item])) ?: null;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Rows that count towards today's balance.
     *
     * @param  Builder<PointTransaction>  $query
     */
    public function scopeSpendable(Builder $query): void
    {
        $query->where('year', now()->year)->whereNull('voided_at');
    }
}
