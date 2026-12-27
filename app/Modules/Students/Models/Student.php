<?php

namespace App\Modules\Students\Models;

use App\Modules\Scanning\Models\Attendance;
use App\Modules\Scanning\Models\PointTransaction;
use App\Modules\Students\Database\Factories\StudentFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $student_number
 * @property string $qr_token
 * @property string $first_name
 * @property string $last_name
 * @property CarbonImmutable|null $birthdate
 * @property string|null $gender
 * @property string|null $guardian_name
 * @property string|null $guardian_phone
 * @property string|null $address
 * @property string|null $photo_path
 * @property bool $is_active
 * @property-read string $full_name
 */
#[Fillable(['first_name', 'last_name', 'birthdate', 'gender', 'guardian_name', 'guardian_phone', 'address', 'is_active'])]
#[Hidden(['qr_token', 'photo_path'])]
#[UseFactory(StudentFactory::class)]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::creating(function (Student $student): void {
            $student->qr_token = self::newQrToken();
        });

        // Built from the primary key, so two students can never share a number.
        static::created(function (Student $student): void {
            $student->student_number = sprintf(
                '%s-%d-%05d',
                strtoupper(config()->string('outreach.student_id_prefix')),
                now()->year,
                $student->id,
            );
            $student->saveQuietly();
        });
    }

    /**
     * The QR code holds only this random value: no name or guessable number.
     */
    public static function newQrToken(): string
    {
        return Str::random(32);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'birthdate' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** @return HasMany<PointTransaction, $this> */
    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    /**
     * Points the student can spend now. Only the current year counts.
     */
    public function balance(): int
    {
        return (int) $this->pointTransactions()->spendable()->sum('points');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path === null
            ? null
            : route('students.photo', ['student' => $this, 'v' => substr(md5($this->photo_path), 0, 8)], false);
    }

    /**
     * @param  Builder<Student>  $query
     */
    public function scopeWithBalance(Builder $query): void
    {
        $query->withSum(
            ['pointTransactions as balance' => fn ($transactions) => $transactions->spendable()],
            'points',
        );
    }

    /**
     * @param  Builder<Student>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        foreach (preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $query->where(fn (Builder $match) => $match
                ->whereLike('first_name', "%{$word}%")
                ->orWhereLike('last_name', "%{$word}%")
                ->orWhereLike('student_number', "%{$word}%"));
        }
    }
}
