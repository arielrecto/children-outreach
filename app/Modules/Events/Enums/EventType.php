<?php

namespace App\Modules\Events\Enums;

enum EventType: string
{
    /** Students are marked present and earn points. */
    case Outreach = 'outreach';

    /** Students spend the points they earned this year. */
    case Bazaar = 'bazaar';
}
