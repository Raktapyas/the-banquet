<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TimeSlot: string
{
    use HasOptions;

    case Day = 'day';
    case Evening = 'evening';

    public function label(): string
    {
        return match ($this) {
            self::Day => 'Day',
            self::Evening => 'Evening',
        };
    }
}
