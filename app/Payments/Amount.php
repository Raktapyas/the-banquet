<?php

namespace App\Payments;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;
use Throwable;

final class Amount
{
    /**
     * Normalize a decimal amount by stripping formatting characters.
     *
     * @throws InvalidArgumentException when the value is not a valid decimal.
     */
    public static function normalize(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException('Amount must be a decimal string or integer.');
        }

        $cleaned = str_replace([',', ' '], '', (string) $value);

        try {
            return (string) BigDecimal::of($cleaned);
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Amount is not a valid decimal value.', previous: $exception);
        }
    }

    /**
     * Compare two amounts numerically. Invalid values are never equal.
     */
    public static function equals(string $expected, mixed $actual): bool
    {
        try {
            return BigDecimal::of(self::normalize($expected))
                ->isEqualTo(BigDecimal::of(self::normalize($actual)));
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Convert an amount in rupees to whole paisa.
     *
     * @throws InvalidArgumentException when the amount is invalid or has fractional paisa.
     */
    public static function toPaisa(string $rupees): int
    {
        try {
            return BigDecimal::of(self::normalize($rupees))
                ->multipliedBy(100)
                ->toScale(0, RoundingMode::Unnecessary)
                ->toInt();
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Amount cannot be converted to whole paisa.', previous: $exception);
        }
    }
}
