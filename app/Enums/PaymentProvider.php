<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PaymentProvider: string
{
    use HasOptions;

    case Esewa = 'esewa';
    case Khalti = 'khalti';

    public function label(): string
    {
        return match ($this) {
            self::Esewa => 'eSewa',
            self::Khalti => 'Khalti',
        };
    }
}
