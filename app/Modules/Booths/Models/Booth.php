<?php

namespace App\Modules\Booths\Models;

use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Database\Factories\BoothFactory;
use App\Modules\Booths\Enums\BoothType;
use App\Modules\Events\Models\Event;
use App\Modules\Scanning\Models\PointTransaction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $event_id
 * @property BoothType $type
 * @property string $name
 * @property bool $is_open
 */
#[Fillable(['type', 'name', 'is_open'])]
#[UseFactory(BoothFactory::class)]
class Booth extends Model
{
    /** @use HasFactory<BoothFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['is_open' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => BoothType::class,
            'is_open' => 'boolean',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function merchants(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->orderBy('name');
    }

    /** @return HasMany<BoothItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BoothItem::class);
    }

    /** @return HasMany<PointTransaction, $this> */
    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    /**
     * Merchants run the booths they are assigned to; event managers run any.
     */
    public function canBeRunBy(User $user): bool
    {
        return $user->can(PermissionName::ManageEvents->value)
            || ($user->can(PermissionName::RunBooths->value) && $this->merchants()->whereKey($user->id)->exists());
    }

    /**
     * @param  Builder<Booth>  $query
     */
    public function scopeRunnableBy(Builder $query, User $user): void
    {
        if ($user->can(PermissionName::ManageEvents->value)) {
            return;
        }

        $query->whereRelation('merchants', 'users.id', $user->can(PermissionName::RunBooths->value) ? $user->id : 0);
    }
}
