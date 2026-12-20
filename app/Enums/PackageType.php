<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PackageType: string
{
    use HasOptions;

    case Wedding = 'wedding';
    case Party = 'party';
    case Corporate = 'corporate';

    public function label(): string
    {
        return match ($this) {
            self::Wedding => 'Wedding',
            self::Party => 'Party',
            self::Corporate => 'Corporate',
        };
    }
}
