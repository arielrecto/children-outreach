<?php

namespace App\Modules\Events\Models;

use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Models\Booth;
use App\Modules\Events\Database\Factories\EventFactory;
use App\Modules\Events\Enums\EventType;
use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Models\PointTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property EventType $type
 * @property string $name
 * @property CarbonImmutable $event_date
 * @property string|null $location
 * @property string|null $description
 * @property bool $is_open
 */
#[Fillable(['type', 'name', 'event_date', 'location', 'description', 'is_open'])]
#[UseFactory(EventFactory::class)]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['is_open' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'event_date' => 'immutable_date:Y-m-d',
            'is_open' => 'boolean',
        ];
    }

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** @return HasMany<Booth, $this> */
    public function booths(): HasMany
    {
        return $this->hasMany(Booth::class);
    }

    /** @return HasMany<PointTransaction, $this> */
    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    /**
     * Events that can be scanned at: still open, and the day has come.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeScannable(Builder $query): void
    {
        $query->where('is_open', true)->whereDate('event_date', '<=', today());
    }

    /**
     * Event managers can change any event; planners only ones still to come.
     */
    public function canBeChangedBy(User $user): bool
    {
        return $user->can(PermissionName::ManageEvents->value)
            || ($user->can(PermissionName::PlanEvents->value) && ! $this->hasStarted());
    }

    public function hasStarted(): bool
    {
        return $this->event_date->toDateString() <= today()->toDateString();
    }
}
