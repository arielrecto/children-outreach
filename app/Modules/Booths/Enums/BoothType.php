<?php

namespace App\Modules\Booths\Enums;

enum BoothType: string
{
    /** Food and item booths take points; game booths give them. */
    case Food = 'food';
    case Items = 'items';
    case Game = 'game';

    public function givesPoints(): bool
    {
        return $this === self::Game;
    }
}
