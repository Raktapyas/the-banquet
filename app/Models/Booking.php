<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\TimeSlot;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Booking extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_code',
        'banquet_id',
        'package_id',
        'package_name',
        'customer_name',
        'customer_phone',
        'customer_email',
        'event_date',
        'time_slot',
        'full_day',
        'guest_count',
        'package_rate',
        'hall_charge',
        'total_amount',
        'status',
        'notes',
        'expires_at',
        'confirmed_at',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'time_slot' => TimeSlot::class,
            'full_day' => 'boolean',
            'status' => BookingStatus::class,
            'guest_count' => 'integer',
            'package_rate' => 'decimal:2',
            'hall_charge' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Store dates as Y-m-d so availability checks and the slot unique index match reliably.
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
        return $this->belongsTo(Banquet::class)->withTrashed();
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class)->orderBy('time_slot');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isFullDay(): bool
    {
        return (bool) $this->full_day;
    }

    public function slotLabel(): string
    {
        return $this->isFullDay() ? 'Full day' : ($this->time_slot?->label() ?? '—');
    }

    public function isPayable(): bool
    {
        return $this->status->isPayable();
    }

    /**
     * A pending_payment booking is holding its slot while it has no expiry or the expiry is in the future.
     */
    public function holdIsActive(): bool
    {
        if ($this->status !== BookingStatus::PendingPayment) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    /**
     * A pending_payment booking has lapsed once its expiry is reached (<= now).
     */
    public function holdHasLapsed(): bool
    {
        if ($this->status !== BookingStatus::PendingPayment || $this->expires_at === null) {
            return false;
        }

        return ! $this->expires_at->isFuture();
    }

    public function hasNeedsReviewPayment(): bool
    {
        return $this->paymentRecords()->contains(
            static fn (Payment $payment): bool => $payment->isFlaggedForReview()
        );
    }

    public function hasOutstandingPayment(): bool
    {
        return $this->paymentRecords()->contains(
            static fn (Payment $payment): bool => $payment->isOutstanding()
        );
    }

    /**
     * Append a marker-prefixed note once. Returns false without writing when the marker is already present.
     */
    public function appendNoteOnce(string $marker, string $text): bool
    {
        if (str_contains((string) $this->notes, $marker)) {
            return false;
        }

        $line = $marker.' '.$text;

        $this->notes = ($this->notes ?? '') !== ''
            ? $this->notes."\n\n".$line
            : $line;

        $this->save();

        return true;
    }

    /**
     * Use the loaded payments relation when available, otherwise query the payments.
     *
     * @return Collection<int, Payment>
     */
    private function paymentRecords(): Collection
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments;
        }

        return $this->payments()->get();
    }
}
