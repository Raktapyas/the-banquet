<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\SlotOption;
use App\Enums\TimeSlot;
use App\Models\Banquet;
use App\Models\BlockedDate;
use App\Models\BookingSlot;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class AvailabilityService
{
    /**
     * Availability for one date across day, evening and full-day choices.
     *
     * @return array{day: bool, evening: bool, full_day: bool}
     */
    public function forDate(Banquet $banquet, CarbonInterface $date): array
    {
        $key = Carbon::parse($date)->toDateString();

        return $this->calendar($banquet, Carbon::parse($date), 1)[$key];
    }

    public function isOptionAvailable(Banquet $banquet, CarbonInterface $date, SlotOption $option): bool
    {
        $flags = $this->forDate($banquet, $date);

        return match ($option) {
            SlotOption::Day => $flags['day'],
            SlotOption::Evening => $flags['evening'],
            SlotOption::FullDay => $flags['full_day'],
        };
    }

    /**
     * Availability for a range of dates keyed by Y-m-d.
     *
     * @return array<string, array{day: bool, evening: bool, full_day: bool}>
     */
    public function calendar(Banquet $banquet, CarbonInterface $start, int $days = 14): array
    {
        $first = Carbon::parse($start)->startOfDay();
        $last = $first->copy()->addDays(max($days, 1) - 1);
        $firstKey = $first->toDateString();
        $lastKey = $last->toDateString();

        $takenSlots = BookingSlot::query()
            ->where('banquet_id', $banquet->getKey())
            ->whereBetween('event_date', [$firstKey, $lastKey])
            ->whereDoesntHave('booking', function ($query): void {
                $query->where('status', BookingStatus::PendingPayment)
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', now());
            })
            ->get(['event_date', 'time_slot']);

        $blocked = BlockedDate::query()
            ->where('banquet_id', $banquet->getKey())
            ->whereBetween('date', [$firstKey, $lastKey])
            ->get(['date', 'time_slot']);

        /** @var array<string, array<string, bool>> $taken */
        $taken = [];
        foreach ($takenSlots as $slot) {
            $taken[$slot->event_date->toDateString()][$slot->time_slot->value] = true;
        }

        /** @var array<string, array{whole_day: bool, slots: array<string, bool>}> $blocks */
        $blocks = [];
        foreach ($blocked as $block) {
            $dateKey = $block->date->toDateString();
            $blocks[$dateKey] ??= ['whole_day' => false, 'slots' => []];

            if ($block->time_slot === null) {
                $blocks[$dateKey]['whole_day'] = true;
            } else {
                $blocks[$dateKey]['slots'][$block->time_slot->value] = true;
            }
        }

        $today = Carbon::today();
        $calendar = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $first->copy()->addDays($i);
            $key = $date->toDateString();

            if ($date->lt($today)) {
                $calendar[$key] = ['day' => false, 'evening' => false, 'full_day' => false];

                continue;
            }

            $blockedWholeDay = $blocks[$key]['whole_day'] ?? false;

            $day = ! $blockedWholeDay
                && ! ($blocks[$key]['slots'][TimeSlot::Day->value] ?? false)
                && ! ($taken[$key][TimeSlot::Day->value] ?? false);

            $evening = ! $blockedWholeDay
                && ! ($blocks[$key]['slots'][TimeSlot::Evening->value] ?? false)
                && ! ($taken[$key][TimeSlot::Evening->value] ?? false);

            $calendar[$key] = [
                'day' => $day,
                'evening' => $evening,
                'full_day' => $day && $evening,
            ];
        }

        return $calendar;
    }
}
