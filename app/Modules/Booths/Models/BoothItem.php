<?php

namespace App\Modules\Booths\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Something sold, or a prize given, for a set number of points. Items are
 * never edited, only added and removed, so a merchant whose page is out of
 * date can never charge a different price than the one on their screen.
 *
 * @property int $id
 * @property int $booth_id
 * @property string $name
 * @property int $points
 */
#[Fillable(['name', 'points'])]
class BoothItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['points' => 'integer'];
    }
}
