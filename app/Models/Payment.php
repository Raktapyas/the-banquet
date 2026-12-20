<?php

namespace App\Models;

use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'banquet_id',
        'booking_id',
        'provider',
        'amount',
        'currency',
        'status',
        'transaction_uuid',
        'provider_transaction_id',
        'provider_pidx',
        'request_payload',
        'response_payload',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function banquet(): BelongsTo
    {
        return $this->belongsTo(Banquet::class)->withTrashed();
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Whether a provider outcome was flagged for manual review.
     */
    public function isFlaggedForReview(): bool
    {
        return (($this->response_payload ?? [])['outcome'] ?? null) === PaymentOutcome::NeedsReview->value;
    }

    /**
     * Whether this payment still awaits a provider outcome (and is not flagged for review).
     */
    public function isOutstanding(): bool
    {
        return in_array($this->status, [PaymentStatus::Initiated, PaymentStatus::Pending], true)
            && ! $this->isFlaggedForReview();
    }
}
