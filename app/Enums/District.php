<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

enum District: string
{
    use HasOptions;

    case Kathmandu = 'kathmandu';
    case Bhaktapur = 'bhaktapur';
    case Lalitpur = 'lalitpur';

    public function label(): string
    {
        return match ($this) {
            self::Kathmandu => 'Kathmandu',
            self::Bhaktapur => 'Bhaktapur',
            self::Lalitpur => 'Lalitpur',
        };
    }

    public static function validationRule(): Enum
    {
        return Rule::enum(self::class);
    }
}
