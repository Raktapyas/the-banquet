<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SlotOption: string
{
    use HasOptions;

    case Day = 'day';
    case Evening = 'evening';
    case FullDay = 'full_day';

    public function label(): string
    {
        return match ($this) {
            self::Day => 'Day',
            self::Evening => 'Evening',
            self::FullDay => 'Full day',
        };
    }

    /**
     * Ledger slots reserved by this choice. Full day books both slots; there is no full_day row.
     *
     * @return list<TimeSlot>
     */
    public function slots(): array
    {
        return match ($this) {
            self::Day => [TimeSlot::Day],
            self::Evening => [TimeSlot::Evening],
            self::FullDay => [TimeSlot::Day, TimeSlot::Evening],
        };
    }

    public function isFullDay(): bool
    {
        return $this === self::FullDay;
    }
}
