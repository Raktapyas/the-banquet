<?php

namespace App\Models;

use App\Enums\TimeSlot;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class BookingSlot extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'banquet_id',
        'booking_id',
        'event_date',
        'time_slot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'time_slot' => TimeSlot::class,
        ];
    }

    /**
     * Store dates as Y-m-d so the slot unique index matches availability checks reliably.
     */
    protected function eventDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value ? Carbon::parse($value)->startOfDay() : null,
            set: fn (mixed $value): ?string => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    public function banquet(): BelongsTo
    {
        return $this->belongsTo(Banquet::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
