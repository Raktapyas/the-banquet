<?php

namespace App\Enums;

enum PaymentOutcome: string
{
    case Succeeded = 'succeeded';
    case Pending = 'pending';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case NeedsReview = 'needs_review';
    case Invalid = 'invalid';
}
